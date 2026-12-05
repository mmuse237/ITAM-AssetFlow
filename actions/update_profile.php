<?php

/* =========================================================
   ASSETFLOW — ACCOUNT PROFILE UPDATE
========================================================= */

require_once __DIR__ . "/../config/auth.php";

/* =========================================================
   AUTHENTICATION AND SECURITY
========================================================= */

$user = requireLogin();

requirePostRequest();
requireCsrfToken();

/* =========================================================
   REDIRECT HELPER
========================================================= */

function profileRedirect($result) {

    header(
        "Location: ../account_settings.php?result=" .
        urlencode($result)
    );

    exit;

}

/* =========================================================
   RETRIEVE SUBMITTED INFORMATION
========================================================= */

$name = $_POST["name"] ?? "";

$email = $_POST["email"] ?? "";

$currentPassword = $_POST["current_password"] ?? "";

if (
    !is_string($name) ||
    !is_string($email) ||
    !is_string($currentPassword)
) {

    profileRedirect("error");

}

$name = trim($name);

$email = strtolower(trim($email));

// Obtain account ID from authenticated session
$userId = (int) $user["user_id"];

/* =========================================================
   SERVER-SIDE INPUT VALIDATION
========================================================= */

// Validate full name
if (
    !mb_check_encoding($name, "UTF-8") ||
    mb_strlen($name, "UTF-8") < 2 ||
    mb_strlen($name, "UTF-8") > 100 ||
    preg_match('/[\x00-\x1F\x7F]/', $name)
) {

    profileRedirect("invalid_name");

}

// Validate email address
if (
    !filter_var($email, FILTER_VALIDATE_EMAIL) ||
    strlen($email) > 100
) {

    profileRedirect("invalid_email");

}

// Validate current password input
if (
    $currentPassword === "" ||
    strlen($currentPassword) > 4096 ||
    strpos($currentPassword, "\0") !== false
) {

    profileRedirect("invalid_password");

}

/* =========================================================
   SECURE PROFILE UPDATE
========================================================= */

try {

    /* =====================================================
       VERIFY CURRENT PASSWORD
    ===================================================== */

    $stmt = $conn->prepare("
        SELECT password_hash
        FROM users
        WHERE user_id = ?
        AND is_active = 1
        LIMIT 1
    ");

    $stmt->bind_param("i", $userId);

    if (!$stmt->execute()) {

        throw new RuntimeException(
            "Account verification failed."
        );

    }

    $account = $stmt->get_result()->fetch_assoc();

    $stmt->close();

    if (
        !$account ||
        !password_verify(
            $currentPassword,
            $account["password_hash"]
        )
    ) {

        profileRedirect("invalid_password");

    }

    /* =====================================================
       PREVENT DUPLICATE EMAIL ADDRESSES
    ===================================================== */

    $stmt = $conn->prepare("
        SELECT user_id
        FROM users
        WHERE email = ?
        AND user_id <> ?
        LIMIT 1
    ");

    $stmt->bind_param(
        "si",
        $email,
        $userId
    );

    if (!$stmt->execute()) {

        throw new RuntimeException(
            "Email verification failed."
        );

    }

    $duplicate =
        $stmt->get_result()->num_rows > 0;

    $stmt->close();

    if ($duplicate) {

        profileRedirect("duplicate_email");

    }

    /* =====================================================
       UPDATE PERSONAL INFORMATION
    ===================================================== */

    $stmt = $conn->prepare("
        UPDATE users
        SET
            name = ?,
            email = ?
        WHERE user_id = ?
        AND is_active = 1
        AND password_hash = ?
        AND role = ?
    ");

    $stmt->bind_param(
        "ssiss",
        $name,
        $email,
        $userId,
        $account["password_hash"],
        $user["role"]
    );

    if (!$stmt->execute()) {

        $errorCode = $stmt->errno;

        $stmt->close();

        if ($errorCode === 1062) {

            profileRedirect("duplicate_email");

        }

        throw new RuntimeException(
            "Profile update failed."
        );

    }

    $stmt->close();

    /* =====================================================
       VERIFY SAVED ACCOUNT INFORMATION
    ===================================================== */

    $updatedUser = requireLogin();

    if (
        $updatedUser["name"] !== $name ||
        $updatedUser["email"] !== $email
    ) {

        profileRedirect("error");

    }

    /* =====================================================
       REFRESH SESSION INFORMATION
    ===================================================== */

    $_SESSION["name"] = $updatedUser["name"];

    $_SESSION["email"] = $updatedUser["email"];

    $_SESSION["last_activity"] = time();

    profileRedirect("profile_updated");

} catch (mysqli_sql_exception $e) {

    // Handle database uniqueness constraint
    if ((int) $e->getCode() === 1062) {

        profileRedirect("duplicate_email");

    }

    error_log(
        "AssetFlow profile update error: " .
        $e->getMessage()
    );

    profileRedirect("error");

} catch (Throwable $e) {

    // Log internal errors securely
    error_log(
        "AssetFlow profile update error: " .
        $e->getMessage()
    );

    profileRedirect("error");

}