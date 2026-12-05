<?php

require_once __DIR__ . "/../config/auth.php";

/* =========================================================
   LOGIN CONFIGURATION
========================================================= */

define("LOGIN_MAX_ATTEMPTS", 5);
define("LOGIN_LOCKOUT_SECONDS", 300);

$dashboards = [
    "Employee" => "../employee_dashboard.php",
    "Manager" => "../manager_dashboard.php",
    "IT Staff" => "../it_dashboard.php",
    "Administrator" => "../admin_dashboard.php"
];

/* =========================================================
   LOGIN HELPERS
========================================================= */

function redirectLoginError($error = "invalid") {

    header(
        "Location: ../index.php?error=" .
        urlencode($error)
    );

    exit;
}

function recordFailedLogin() {

    $_SESSION["failed_login_attempts"] =
        (int) ($_SESSION["failed_login_attempts"] ?? 0) + 1;

    if (
        $_SESSION["failed_login_attempts"] >=
        LOGIN_MAX_ATTEMPTS
    ) {

        $_SESSION["login_locked_until"] =
            time() + LOGIN_LOCKOUT_SECONDS;

        redirectLoginError("locked");

    }

    redirectLoginError("invalid");
}

/* =========================================================
   REQUEST METHOD VALIDATION
========================================================= */

if ($_SERVER["REQUEST_METHOD"] !== "POST") {

    header("Location: ../index.php");
    exit;

}

/* =========================================================
   CSRF PROTECTION
========================================================= */

if (!verifyCsrfToken($_POST["csrf_token"] ?? null)) {

    redirectLoginError("csrf");

}

/* =========================================================
   FAILED LOGIN PROTECTION
========================================================= */

$lockedUntil =
    (int) ($_SESSION["login_locked_until"] ?? 0);

if ($lockedUntil > time()) {

    redirectLoginError("locked");

}

if ($lockedUntil > 0 && $lockedUntil <= time()) {

    unset(
        $_SESSION["failed_login_attempts"],
        $_SESSION["login_locked_until"]
    );

}

/* =========================================================
   VALIDATE SUBMITTED CREDENTIALS
========================================================= */

$emailInput = $_POST["email"] ?? "";
$password = $_POST["password"] ?? "";

if (
    !is_string($emailInput) ||
    !is_string($password)
) {

    recordFailedLogin();

}

$email = trim($emailInput);

if (
    !filter_var($email, FILTER_VALIDATE_EMAIL) ||
    strlen($email) > 100 ||
    $password === "" ||
    strlen($password) > 4096 ||
    strpos($password, "\0") !== false
) {

    recordFailedLogin();

}

/* =========================================================
   AUTHENTICATE USER
========================================================= */

try {

    $stmt = $conn->prepare("
        SELECT
            user_id,
            name,
            email,
            password_hash,
            role,
            is_active
        FROM users
        WHERE email = ?
        LIMIT 1
    ");

    $stmt->bind_param("s", $email);

    $stmt->execute();

    $user = $stmt->get_result()->fetch_assoc();

    $stmt->close();

    /* VERIFY PASSWORD */

    if (
        !$user ||
        !password_verify(
            $password,
            $user["password_hash"]
        )
    ) {

        recordFailedLogin();

    }

    /* VERIFY ACCOUNT STATUS */

    if ((int) $user["is_active"] !== 1) {

        recordFailedLogin();

    }

    /* VERIFY AUTHORIZED ROLE */

    if (!isset($dashboards[$user["role"]])) {

        recordFailedLogin();

    }

    $dashboard = $dashboards[$user["role"]];

    /* =====================================================
       ESTABLISH AUTHENTICATED SESSION
    ===================================================== */

    $newToken = bin2hex(random_bytes(32));

    $_SESSION = [];

    if (!session_regenerate_id(true)) {

        throw new RuntimeException(
            "Unable to regenerate session ID."
        );

    }

    $_SESSION["user_id"] =
        (int) $user["user_id"];

    $_SESSION["name"] =
        $user["name"];

    $_SESSION["email"] =
        $user["email"];

    $_SESSION["role"] =
        $user["role"];

    $_SESSION["csrf_token"] =
        $newToken;

    $_SESSION["login_time"] =
        time();

    $_SESSION["last_activity"] =
        time();

    /* REDIRECT TO AUTHORIZED DASHBOARD */

    header("Location: " . $dashboard);

    exit;

} catch (Throwable $exception) {

    error_log(
        "AssetFlow login error: " .
        $exception->getMessage()
    );

    redirectLoginError("database");

}