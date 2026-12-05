<?php

/* =========================================================
   ASSETFLOW APPLICATION CONFIGURATION
========================================================= */

// Application timezone
date_default_timezone_set("America/Chicago");

// Session inactivity limit: 30 minutes
define("ITAM_SESSION_TIMEOUT", 1800);

// Application base path
define("ITAM_BASE_URL", "/ITAM/");

/* =========================================================
   SECURE SESSION CONFIGURATION
========================================================= */

if (session_status() === PHP_SESSION_NONE) {

    // Prevent acceptance of uninitialized session IDs
    ini_set("session.use_strict_mode", "1");

    // Only allow session IDs through cookies
    ini_set("session.use_only_cookies", "1");
    ini_set("session.use_cookies", "1");
    ini_set("session.use_trans_sid", "0");

    // Detect HTTPS connections
    $isHttps =
        !empty($_SERVER["HTTPS"]) &&
        strtolower($_SERVER["HTTPS"]) !== "off";

    // Configure session cookie security
    session_set_cookie_params([

        "lifetime" => 0,
        "path" => ITAM_BASE_URL,
        "domain" => "",
        "secure" => $isHttps,
        "httponly" => true,
        "samesite" => "Lax"

    ]);

    session_start();

}

/* =========================================================
   DATABASE CONNECTION
========================================================= */

require_once __DIR__ . "/database.php";

/* =========================================================
   CACHE PROTECTION
========================================================= */

function preventPageCaching() {

    header(
        "Cache-Control: no-store, no-cache, " .
        "must-revalidate, max-age=0"
    );

    header("Pragma: no-cache");
    header("Expires: 0");

}

/* =========================================================
   LOGIN REDIRECTION
========================================================= */

function redirectToLogin($reason = "") {

    preventPageCaching();

    $url = ITAM_BASE_URL . "index.php";

    if ($reason !== "") {

        $url .= "?error=" . urlencode($reason);

    }

    header("Location: " . $url);

    exit;

}

/* =========================================================
   SESSION TERMINATION
========================================================= */

function endUserSession($reason = "") {

    preventPageCaching();

    // Clear all session information
    $_SESSION = [];

    // Remove the session cookie
    if (ini_get("session.use_cookies")) {

        $params = session_get_cookie_params();

        setcookie(
            session_name(),
            "",
            [
                "expires" => time() - 42000,
                "path" => $params["path"],
                "domain" => $params["domain"],
                "secure" => $params["secure"],
                "httponly" => $params["httponly"],
                "samesite" => $params["samesite"] ?? "Lax"
            ]
        );

    }

    // Destroy the server-side session
    if (session_status() === PHP_SESSION_ACTIVE) {

        session_destroy();

    }

    redirectToLogin($reason);

}

/* =========================================================
   AUTHENTICATION VALIDATION
========================================================= */

function requireLogin() {

    global $conn;

    preventPageCaching();

    // Require an authenticated user
    if (empty($_SESSION["user_id"])) {

        redirectToLogin();

    }

    $userId = filter_var(
        $_SESSION["user_id"],
        FILTER_VALIDATE_INT
    );

    if ($userId === false || $userId <= 0) {

        endUserSession();

    }

    /* SESSION INACTIVITY TIMEOUT */

    $currentTime = time();

    $lastActivity =
        (int) ($_SESSION["last_activity"] ?? 0);

    if (
        $lastActivity <= 0 ||
        $currentTime - $lastActivity
            >= ITAM_SESSION_TIMEOUT
    ) {

        endUserSession("expired");

    }

    /* RETRIEVE CURRENT ACCOUNT INFORMATION */

    try {

        $stmt = $conn->prepare("
            SELECT
                user_id,
                name,
                email,
                role,
                is_active
            FROM users
            WHERE user_id = ?
            LIMIT 1
        ");

        $stmt->bind_param("i", $userId);

        $stmt->execute();

        $user = $stmt->get_result()->fetch_assoc();

        $stmt->close();

    } catch (Throwable $exception) {

        error_log(
            "AssetFlow authentication error: " .
            $exception->getMessage()
        );

        http_response_code(503);

        exit(
            "The system is temporarily unavailable. " .
            "Please try again later."
        );

    }

    /* ACCOUNT STATUS VALIDATION */

    if (!$user || (int) $user["is_active"] !== 1) {

        endUserSession("inactive");

    }

    /* VALIDATE RECOGNIZED SYSTEM ROLES */

    $validRoles = [

        "Employee",
        "Manager",
        "IT Staff",
        "Administrator"

    ];

    if (!in_array(
        $user["role"],
        $validRoles,
        true
    )) {

        endUserSession("invalid_role");

    }

    /* DETECT ACCOUNT PERMISSION CHANGES */

    if (
        ($_SESSION["role"] ?? "") !== $user["role"]
    ) {

        endUserSession("role_changed");

    }

    /* REFRESH SESSION INFORMATION */

    $_SESSION["user_id"] = (int) $user["user_id"];

    $_SESSION["name"] = $user["name"];

    $_SESSION["email"] = $user["email"];

    $_SESSION["role"] = $user["role"];

    $_SESSION["last_activity"] = $currentTime;

    // Ensure a valid CSRF token exists
    csrfToken();

    return $user;

}

/* =========================================================
   ROLE-BASED AUTHORIZATION
========================================================= */

function requireRole($allowedRoles) {

    $user = requireLogin();

    if (is_string($allowedRoles)) {

        $allowedRoles = [$allowedRoles];

    }

    if (
        !is_array($allowedRoles) ||
        !in_array(
            $user["role"],
            $allowedRoles,
            true
        )
    ) {

        http_response_code(403);

        exit(
            "Access denied. You do not have permission " .
            "to access this resource."
        );

    }

    return $user;

}

/* =========================================================
   AUTHENTICATED USER HELPERS
========================================================= */

function currentUserId() {

    return (int) ($_SESSION["user_id"] ?? 0);

}

function currentUserRole() {

    return $_SESSION["role"] ?? "";

}

function hasRole($role) {

    return currentUserRole() === $role;

}

/* =========================================================
   CSRF TOKEN MANAGEMENT
========================================================= */

function csrfToken() {

    if (
        empty($_SESSION["csrf_token"]) ||
        !is_string($_SESSION["csrf_token"]) ||
        strlen($_SESSION["csrf_token"]) !== 64
    ) {

        $_SESSION["csrf_token"] =
            bin2hex(random_bytes(32));

    }

    return $_SESSION["csrf_token"];

}

/* =========================================================
   CSRF TOKEN VALIDATION
========================================================= */

function verifyCsrfToken($token) {

    $sessionToken = $_SESSION["csrf_token"] ?? null;

    return

        is_string($token) &&

        is_string($sessionToken) &&

        strlen($token) === 64 &&

        strlen($sessionToken) === 64 &&

        hash_equals($sessionToken, $token);

}

/* =========================================================
   REQUEST METHOD VALIDATION
========================================================= */

function requirePostRequest() {

    if (
        ($_SERVER["REQUEST_METHOD"] ?? "") !== "POST"
    ) {

        header("Allow: POST");

        http_response_code(405);

        exit("Method not allowed.");

    }

}

/* =========================================================
   REQUIRED CSRF PROTECTION
========================================================= */

function requireCsrfToken() {

    if (!verifyCsrfToken(
        $_POST["csrf_token"] ?? null
    )) {

        http_response_code(403);

        exit(
            "Invalid security token. " .
            "Please refresh the page and try again."
        );

    }

}

/* =========================================================
   SAFE HTML OUTPUT
========================================================= */

function escapeHtml($value) {

    return htmlspecialchars(

        (string) $value,

        ENT_QUOTES | ENT_SUBSTITUTE,

        "UTF-8"

    );

}

/* =========================================================
   CENTRALIZED PASSWORD POLICY
========================================================= */

define("ITAM_PASSWORD_MIN_LENGTH", 12);
define("ITAM_PASSWORD_MAX_BYTES", 72);

function isValidPassword($password) {

    return
        is_string($password) &&
        mb_check_encoding($password, "UTF-8") &&
        mb_strlen($password, "UTF-8")
            >= ITAM_PASSWORD_MIN_LENGTH &&
        strlen($password)
            <= ITAM_PASSWORD_MAX_BYTES &&
        strpos($password, "\0") === false;

}