<?php

/* =========================================================
   ASSETFLOW — SECURE PASSWORD CHANGE
========================================================= */

require_once __DIR__ . "/../config/auth.php";

// Verify authenticated account
$user = requireLogin();

// Enforce POST and CSRF protection
requirePostRequest();
requireCsrfToken();

/* =========================================================
   REDIRECT WITH FEEDBACK
========================================================= */

function passwordRedirect($result) {

    header(
        "Location: ../account_settings.php?result=" .
        urlencode($result)
    );

    exit;

}

/* =========================================================
   RETRIEVE SUBMITTED PASSWORDS
========================================================= */

$currentPassword = $_POST["current_password"] ?? "";

$newPassword = $_POST["new_password"] ?? "";

$confirmPassword = $_POST["confirm_password"] ?? "";

// Validate submitted data types
if (
    !is_string($currentPassword) ||
    !is_string($newPassword) ||
    !is_string($confirmPassword)
) {

    passwordRedirect("error");

}

$userId = (int) $user["user_id"];

/* =========================================================
   PASSWORD VALIDATION
========================================================= */

// Require current password
if (
    $currentPassword === "" ||
    strlen($currentPassword) > 4096 ||
    strpos($currentPassword, "\0") !== false
) {

    passwordRedirect("invalid_password");

}

// Verify password confirmation
if ($newPassword !== $confirmPassword) {

    passwordRedirect("password_mismatch");

}

// Apply centralized password policy
if (!isValidPassword($newPassword)) {

    passwordRedirect("weak_password");

}

/* =========================================================
   SECURE PASSWORD UPDATE
========================================================= */

try {

    // Retrieve current password hash
    $stmt = $conn->prepare("
        SELECT password_hash
        FROM users
        WHERE user_id = ?
        AND is_active = 1
        LIMIT 1
    ");

    $stmt->bind_param("i", $userId);

    $stmt->execute();

    $account = $stmt->get_result()->fetch_assoc();

    $stmt->close();

    // Verify current password
    if (
        !$account ||
        !password_verify(
            $currentPassword,
            $account["password_hash"]
        )
    ) {

        passwordRedirect("invalid_password");

    }

    // Prevent reuse of the current password
    if (
        password_verify(
            $newPassword,
            $account["password_hash"]
        )
    ) {

        passwordRedirect("same_password");

    }

    // Generate secure password hash
    $newPasswordHash = password_hash(
        $newPassword,
        PASSWORD_DEFAULT
    );

    // Update password only if the account remains valid
    $stmt = $conn->prepare("
        UPDATE users
        SET password_hash = ?
        WHERE user_id = ?
        AND is_active = 1
        AND password_hash = ?
        AND role = ?
    ");

    $stmt->bind_param(
        "siss",
        $newPasswordHash,
        $userId,
        $account["password_hash"],
        $user["role"]
    );

    if (!$stmt->execute()) {

        $stmt->close();

        passwordRedirect("error");

    }

    $affectedRows = $stmt->affected_rows;

    $stmt->close();

    // Confirm successful password update
    if ($affectedRows !== 1) {

        passwordRedirect("error");

    }

    /* =====================================================
       REFRESH SESSION SECURITY
    ===================================================== */

    // Regenerate session ID
    if (!session_regenerate_id(true)) {

        error_log(
            "AssetFlow: Session regeneration failed " .
            "after password change."
        );

        endUserSession();

    }

    // Generate new CSRF token
    $_SESSION["csrf_token"] =
        bin2hex(random_bytes(32));

    // Remove previous request-specific token
    unset($_SESSION["request_csrf_token"]);

    // Refresh session activity
    $_SESSION["last_activity"] = time();

    // Redirect with success notification
    passwordRedirect("password_updated");

} catch (Throwable $e) {

    // Log internal errors without exposing database details
    error_log(
        "AssetFlow password change error: " .
        $e->getMessage()
    );

    passwordRedirect("error");

}