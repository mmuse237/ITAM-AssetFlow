<?php

require_once __DIR__ . "/config/auth.php";

/* =========================================================
   AUTHENTICATED USER REDIRECTION
========================================================= */

$dashboards = [
    "Employee" => "employee_dashboard.php",
    "Manager" => "manager_dashboard.php",
    "IT Staff" => "it_dashboard.php",
    "Administrator" => "admin_dashboard.php"
];

if (!empty($_SESSION["user_id"])) {

    $user = requireLogin();

    if (isset($dashboards[$user["role"]])) {

        header("Location: " . $dashboards[$user["role"]]);
        exit;

    }

}

/* =========================================================
   AUTHENTICATION FEEDBACK
========================================================= */

$error = $_GET["error"] ?? "";

$errorMessages = [

    "invalid" =>
        "Invalid email or password. Please try again.",

    "expired" =>
        "Your session has expired. Please sign in again.",

    "inactive" =>
        "Your account is inactive. Please contact your administrator.",

    "role_changed" =>
        "Your account permissions have changed. Please sign in again.",

    "invalid_role" =>
        "Your account does not have valid system permissions.",

    "csrf" =>
        "Your security token has expired. Please try again.",

    "locked" =>
        "Too many unsuccessful login attempts. Please try again in 5 minutes.",

    "database" =>
        "Unable to sign in at this time. Please try again later."

];

$errorMessage = "";

if (isset($_GET["error"])) {

    $errorMessage = is_string($error)
        ? ($errorMessages[$error] ??
            "Invalid email or password. Please try again.")
        : "Unable to sign in. Please try again.";

}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <meta name="theme-color" content="#0f172a">

    <title>Sign In | AssetFlow</title>

    <link rel="icon"
          type="image/svg+xml"
          href="assets/logo.svg">

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
        rel="stylesheet">

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css"
        rel="stylesheet">

    <link rel="stylesheet" href="css/style.css">

    <style>

        /* =================================================
           PAGE FOUNDATION
        ================================================= */

        * {
            box-sizing: border-box;
        }

        body.assetflow-login {
            margin: 0;
            background: #ffffff;
            color: #0f172a;
            min-height: 100vh;
        }

        .login-layout {
            display: grid;
            grid-template-columns: 1fr 1fr;
            min-height: 100vh;
            min-height: 100dvh;
        }

        /* =================================================
           BRAND PANEL
        ================================================= */

        .login-brand-panel {
            position: relative;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            min-width: 0;
            padding: 48px 56px;
            overflow: hidden;
            background:
                radial-gradient(
                    ellipse at 100% 100%,
                    rgba(37, 99, 235, 0.25),
                    transparent 65%
                ),
                #0f172a;
            color: #ffffff;
        }

        .login-brand-panel::before {
            content: "";
            position: absolute;
            width: 440px;
            height: 440px;
            right: -240px;
            top: -200px;
            border: 1px solid rgba(148, 163, 184, 0.12);
            border-radius: 50%;
            pointer-events: none;
        }

        .login-brand-panel::after {
            content: "";
            position: absolute;
            width: 550px;
            height: 550px;
            right: -260px;
            bottom: -300px;
            border: 1px solid rgba(148, 163, 184, 0.12);
            border-radius: 50%;
            pointer-events: none;
        }

        .login-brand {
            position: relative;
            z-index: 1;
            display: flex;
            align-items: center;
            gap: 14px;
        }

        .login-brand-logo {
            flex: 0 0 48px;
            width: 48px;
            height: 48px;
        }

        .login-brand-name {
            font-size: 1.55rem;
            font-weight: 700;
            letter-spacing: -0.04em;
            line-height: 1.2;
        }

        .login-brand-subtitle {
            margin-top: 5px;
            color: #94a3b8;
            font-size: 0.65rem;
            font-weight: 600;
            letter-spacing: 0.14em;
            text-transform: uppercase;
        }

        /* BRAND CONTENT */

        .login-brand-content {
            position: relative;
            z-index: 1;
            max-width: 520px;
            padding: 48px 0;
        }

        .login-platform-label {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 7px 12px;
            margin-bottom: 24px;
            border: 1px solid rgba(148, 163, 184, 0.2);
            border-radius: 30px;
            background: rgba(255, 255, 255, 0.05);
            color: #cbd5e1;
            font-size: 0.75rem;
            font-weight: 500;
        }

        .login-platform-dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: #2dd4bf;
        }

        .login-brand-title {
            color: #ffffff;
            font-size: clamp(2rem, 3.4vw, 3.2rem);
            font-weight: 700;
            letter-spacing: -0.045em;
            line-height: 1.15;
            margin-bottom: 20px;
        }

        .login-brand-title span {
            color: #60a5fa;
        }

        .login-brand-description {
            color: #94a3b8;
            font-size: 0.98rem;
            line-height: 1.8;
            max-width: 460px;
            margin-bottom: 34px;
        }

        /* PLATFORM FEATURES */

        .login-features {
            display: flex;
            flex-direction: column;
            gap: 22px;
        }

        .login-feature {
            display: flex;
            align-items: center;
            gap: 14px;
        }

        .login-feature-icon {
            display: flex;
            align-items: center;
            justify-content: center;
            flex: 0 0 42px;
            width: 42px;
            height: 42px;
            border-radius: 11px;
            border: 1px solid rgba(96, 165, 250, 0.16);
            background: rgba(37, 99, 235, 0.12);
            color: #93c5fd;
            font-size: 1.1rem;
        }

        .login-feature-title {
            color: #f8fafc;
            font-size: 0.875rem;
            font-weight: 600;
            margin-bottom: 3px;
        }

        .login-feature-description {
            color: #94a3b8;
            font-size: 0.78rem;
            line-height: 1.5;
        }

        .login-brand-footer {
            position: relative;
            z-index: 1;
            color: #94a3b8;
            font-size: 0.75rem;
        }

        /* =================================================
           LOGIN FORM PANEL
        ================================================= */

        .login-form-panel {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            min-width: 0;
            padding: 48px;
            background: #ffffff;
        }

        .login-form-container {
            width: 100%;
            max-width: 420px;
        }

        .login-mobile-brand {
            display: none;
        }

        .login-security-icon {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 54px;
            height: 54px;
            margin-bottom: 24px;
            background: #eff6ff;
            color: #2563eb;
            border: 1px solid #dbeafe;
            border-radius: 14px;
            font-size: 1.5rem;
        }

        .login-title {
            color: #0f172a;
            font-size: 2rem;
            font-weight: 700;
            letter-spacing: -0.04em;
            margin-bottom: 9px;
        }

        .login-description {
            color: #64748b;
            font-size: 0.9rem;
            line-height: 1.6;
            margin-bottom: 30px;
        }

        /* FORM FIELDS */

        .login-field {
            margin-bottom: 22px;
        }

        .login-field .form-label {
            display: block;
            color: #334155;
            font-size: 0.85rem;
            font-weight: 600;
            margin-bottom: 9px;
        }

        .login-input-wrapper {
            position: relative;
        }

        .login-input-wrapper > i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #64748b;
            font-size: 1rem;
            pointer-events: none;
        }

        .login-input-wrapper .form-control {
            width: 100%;
            min-height: 50px;
            padding: 12px 15px 12px 43px;
            border: 1px solid #cbd5e1;
            border-radius: 9px;
            font-size: 0.9rem;
            background: #ffffff;
            color: #0f172a;
        }

        .login-input-wrapper .form-control:focus {
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
        }

        .login-input-wrapper .form-control::placeholder {
            color: #64748b;
        }

        .login-password-wrapper .form-control {
            padding-right: 48px;
        }

        .login-password-toggle {
            position: absolute;
            top: 50%;
            right: 5px;
            transform: translateY(-50%);
            display: flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            padding: 0;
            background: transparent;
            border: 0;
            border-radius: 7px;
            color: #64748b;
        }

        .login-password-toggle:hover {
            background: #f1f5f9;
            color: #2563eb;
        }

        .login-password-toggle:focus-visible {
            outline: 2px solid #2563eb;
            outline-offset: 1px;
        }

        /* SIGN IN BUTTON */

        .login-submit {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            width: 100%;
            min-height: 50px;
            margin-top: 28px;
            padding: 12px 20px;
            border-radius: 9px;
            background: #2563eb;
            border-color: #2563eb;
            color: #ffffff;
            font-size: 0.9rem;
            font-weight: 600;
        }

        .login-submit:hover,
        .login-submit:focus {
            background: #1d4ed8;
            border-color: #1d4ed8;
            color: #ffffff;
        }

        /* AUTHENTICATION MESSAGES */

        .login-alert {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            padding: 14px;
            border-radius: 9px;
            margin-bottom: 24px;
            font-size: 0.82rem;
            line-height: 1.6;
        }

        .login-alert i {
            flex-shrink: 0;
            font-size: 1rem;
        }

        /* ACCOUNT SUPPORT */

        .login-support {
            margin-top: 26px;
            padding-top: 24px;
            border-top: 1px solid #e2e8f0;
            text-align: center;
        }

        .login-support-title {
            color: #334155;
            font-size: 0.82rem;
            font-weight: 600;
            margin-bottom: 5px;
        }

        .login-support-description {
            color: #64748b;
            font-size: 0.78rem;
            line-height: 1.6;
            margin-bottom: 0;
        }

        .login-security-footer {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            margin-top: 32px;
            color: #64748b;
            font-size: 0.75rem;
        }

        .login-security-footer i {
            color: #0f766e;
        }

        .login-mobile-footer {
            display: none;
        }

        /* =================================================
           TABLET
        ================================================= */

        @media (max-width: 1199.98px) {

            .login-brand-panel {
                padding: 36px;
            }

            .login-form-panel {
                padding: 36px;
            }

            .login-brand-title {
                font-size: 2.3rem;
            }

        }

        /* =================================================
           MOBILE
        ================================================= */

        @media (max-width: 767.98px) {

            .login-layout {
                grid-template-columns: minmax(0, 1fr);
            }

            .login-brand-panel {
                display: none;
            }

            .login-form-panel {
                min-height: 100vh;
                min-height: 100dvh;
                justify-content: center;
                padding: 28px 24px;
            }

            .login-form-container {
                max-width: 440px;
            }

            .login-mobile-brand {
                display: flex;
                align-items: center;
                gap: 12px;
                margin-bottom: 40px;
            }

            .login-mobile-brand img {
                width: 44px;
                height: 44px;
            }

            .login-mobile-brand .login-brand-name {
                color: #0f172a;
                font-size: 1.4rem;
            }

            .login-mobile-brand .login-brand-subtitle {
                color: #64748b;
            }

            .login-security-icon {
                display: none;
            }

            .login-title {
                font-size: 1.8rem;
            }

            .login-description {
                margin-bottom: 26px;
            }

            .login-mobile-footer {
                display: block;
                margin-top: 30px;
                color: #64748b;
                font-size: 0.72rem;
                text-align: center;
            }

        }

        @media (max-width: 359.98px) {

            .login-form-panel {
                padding: 24px 16px;
            }

        }

        @media (prefers-reduced-motion: reduce) {

            *,
            *::before,
            *::after {
                transition: none !important;
                animation: none !important;
            }

        }

    </style>

</head>

<body class="assetflow-login">

<main class="login-layout">

    <!-- =================================================
         BRAND PANEL
    ================================================== -->

    <section class="login-brand-panel"
             aria-label="About AssetFlow">

        <!-- BRAND LOGO -->

        <div class="login-brand">

            <img src="assets/logo.svg"
                 class="login-brand-logo"
                 alt=""
                 width="48"
                 height="48">

            <div>

                <div class="login-brand-name">

                    AssetFlow

                </div>

                <div class="login-brand-subtitle">

                    IT Asset Management

                </div>

            </div>

        </div>

        <!-- PLATFORM INTRODUCTION -->

        <div class="login-brand-content">

            <div class="login-platform-label">

                <span class="login-platform-dot"
                      aria-hidden="true"></span>

                Enterprise Asset Management

            </div>

            <h2 class="login-brand-title">

                Manage your assets.<br>

                <span>Simplify your workflow.</span>

            </h2>

            <p class="login-brand-description">

                A centralized workspace for managing IT equipment,
                streamlining approvals and tracking assets throughout
                their entire lifecycle.

            </p>

            <!-- PLATFORM FEATURES -->

            <div class="login-features">

                <div class="login-feature">

                    <div class="login-feature-icon"
                         aria-hidden="true">

                        <i class="bi bi-box-seam"></i>

                    </div>

                    <div>

                        <div class="login-feature-title">

                            Centralized Asset Management

                        </div>

                        <div class="login-feature-description">

                            Manage equipment inventory and availability.

                        </div>

                    </div>

                </div>

                <div class="login-feature">

                    <div class="login-feature-icon"
                         aria-hidden="true">

                        <i class="bi bi-diagram-3"></i>

                    </div>

                    <div>

                        <div class="login-feature-title">

                            Streamlined Request Workflows

                        </div>

                        <div class="login-feature-description">

                            Connect employees, managers and IT teams.

                        </div>

                    </div>

                </div>

                <div class="login-feature">

                    <div class="login-feature-icon"
                         aria-hidden="true">

                        <i class="bi bi-shield-check"></i>

                    </div>

                    <div>

                        <div class="login-feature-title">

                            Role-Based Access Control

                        </div>

                        <div class="login-feature-description">

                            Manage access through authorized user roles.

                        </div>

                    </div>

                </div>

                <div class="login-feature">

                    <div class="login-feature-icon"
                         aria-hidden="true">

                        <i class="bi bi-arrow-repeat"></i>

                    </div>

                    <div>

                        <div class="login-feature-title">

                            Complete Equipment Lifecycle

                        </div>

                        <div class="login-feature-description">

                            Track assignments, returns and retirement.

                        </div>

                    </div>

                </div>

            </div>

        </div>

        <!-- BRAND FOOTER -->

        <div class="login-brand-footer">

            &copy; <?= date("Y") ?> AssetFlow.
            IT Asset Management System.

        </div>

    </section>

    <!-- =================================================
         LOGIN FORM PANEL
    ================================================== -->

    <section class="login-form-panel"
             aria-labelledby="loginTitle">

        <div class="login-form-container">

            <!-- MOBILE BRAND -->

            <div class="login-mobile-brand">

                <img src="assets/logo.svg"
                     alt=""
                     width="44"
                     height="44">

                <div>

                    <div class="login-brand-name">

                        AssetFlow

                    </div>

                    <div class="login-brand-subtitle">

                        IT Asset Management

                    </div>

                </div>

            </div>

            <!-- LOGIN HEADING -->

            <div class="login-security-icon"
                 aria-hidden="true">

                <i class="bi bi-shield-lock"></i>

            </div>

            <h1 class="login-title"
                id="loginTitle">

                Welcome back

            </h1>

            <p class="login-description">

                Sign in to access your AssetFlow workspace.

            </p>

            <!-- AUTHENTICATION FEEDBACK -->

            <?php if ($errorMessage !== ""): ?>

                <div class="alert alert-<?= in_array(
                    $error,
                    ["expired", "locked", "csrf"],
                    true
                ) ? "warning" : "danger" ?> login-alert"
                     role="alert">

                    <i class="bi bi-exclamation-circle"
                       aria-hidden="true"></i>

                    <div>

                        <?= escapeHtml($errorMessage) ?>

                    </div>

                </div>

            <?php endif; ?>

            <!-- LOGIN FORM -->

            <form action="actions/login.php"
                  method="POST"
                  id="loginForm">

                <input type="hidden"
                       name="csrf_token"
                       value="<?= escapeHtml(csrfToken()) ?>">

                <!-- EMAIL ADDRESS -->

                <div class="login-field">

                    <label for="email"
                           class="form-label">

                        Email Address

                    </label>

                    <div class="login-input-wrapper">

                        <i class="bi bi-envelope"
                           aria-hidden="true"></i>

                        <input type="email"
                               class="form-control"
                               id="email"
                               name="email"
                               placeholder="Enter your email address"
                               autocomplete="username"
                               maxlength="100"
                               required>

                    </div>

                </div>

                <!-- PASSWORD -->

                <div class="login-field">

                    <label for="password"
                           class="form-label">

                        Password

                    </label>

                    <div class="login-input-wrapper login-password-wrapper">

                        <i class="bi bi-lock"
                           aria-hidden="true"></i>

                        <input type="password"
                               class="form-control"
                               id="password"
                               name="password"
                               placeholder="Enter your password"
                               autocomplete="current-password"
                               required>

                        <button type="button"
                                class="login-password-toggle"
                                id="passwordToggle"
                                aria-label="Show password"
                                aria-pressed="false">

                            <i class="bi bi-eye"
                               aria-hidden="true"></i>

                        </button>

                    </div>

                </div>

                <!-- SIGN IN BUTTON -->

                <button type="submit"
                        class="btn btn-primary login-submit"
                        id="loginSubmit">

                    <span>Sign In</span>

                    <i class="bi bi-arrow-right"
                       aria-hidden="true"></i>

                </button>

            </form>

            <!-- ACCOUNT SUPPORT -->

            <div class="login-support">

                <div class="login-support-title">

                    Need help accessing your account?

                </div>

                <p class="login-support-description">

                    Contact your system administrator for account
                    assistance or password recovery.

                </p>

            </div>

            <!-- SECURITY FOOTER -->

            <div class="login-security-footer">

                <i class="bi bi-shield-check"
                   aria-hidden="true"></i>

                Authorized personnel only

            </div>

            <div class="login-mobile-footer">

                &copy; <?= date("Y") ?> AssetFlow.
                IT Asset Management System.

            </div>

        </div>

    </section>

</main>

<script
    src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js">
</script>

<!-- =====================================================
     LOGIN INTERACTIONS
====================================================== -->

<script>

document.addEventListener("DOMContentLoaded", function () {

    const password =
        document.getElementById("password");

    const passwordToggle =
        document.getElementById("passwordToggle");

    const loginForm =
        document.getElementById("loginForm");

    const loginSubmit =
        document.getElementById("loginSubmit");

    /* PASSWORD VISIBILITY */

    passwordToggle.addEventListener("click", function () {

        const showPassword =
            password.type === "password";

        password.type = showPassword
            ? "text"
            : "password";

        const icon = passwordToggle.querySelector("i");

        icon.className = showPassword
            ? "bi bi-eye-slash"
            : "bi bi-eye";

        passwordToggle.setAttribute(
            "aria-label",
            showPassword
                ? "Hide password"
                : "Show password"
        );

        passwordToggle.setAttribute(
            "aria-pressed",
            String(showPassword)
        );

    });

    /* PREVENT ACCIDENTAL DOUBLE SUBMISSION */

    loginForm.addEventListener("submit", function () {

        loginSubmit.disabled = true;

        loginSubmit.innerHTML =
            '<span class="spinner-border spinner-border-sm" ' +
            'aria-hidden="true"></span>' +
            '<span>Signing in...</span>';

    });

    /* RESTORE BUTTON ON BROWSER BACK NAVIGATION */

    window.addEventListener("pageshow", function () {

        loginSubmit.disabled = false;

        loginSubmit.innerHTML =
            '<span>Sign In</span>' +
            '<i class="bi bi-arrow-right" ' +
            'aria-hidden="true"></i>';

    });

});

</script>

</body>

</html>