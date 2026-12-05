<?php

require_once __DIR__ . "/config/auth.php";

/* =========================================================
   AUTHENTICATION AND PAGE CONFIGURATION
========================================================= */

$user = requireLogin();

$name = $user["name"];
$pageTitle = "Account Settings";
$activePage = "account_settings.php";

$dashboards = [
    "Employee" => "employee_dashboard.php",
    "Manager" => "manager_dashboard.php",
    "IT Staff" => "it_dashboard.php",
    "Administrator" => "admin_dashboard.php"
];

$dashboard = $dashboards[$user["role"]];

$token = csrfToken();

/* ACCOUNT INITIALS */

$nameParts = preg_split(
    "/\s+/u",
    trim($user["name"]),
    -1,
    PREG_SPLIT_NO_EMPTY
);

$initials = "";

if (!empty($nameParts)) {

    $initials = mb_substr($nameParts[0], 0, 1);

    if (count($nameParts) > 1) {

        $initials .= mb_substr(
            $nameParts[count($nameParts) - 1],
            0,
            1
        );

    }

}

$initials = mb_strtoupper($initials ?: "U");

/* =========================================================
   ACCOUNT FEEDBACK
========================================================= */

$result = $_GET["result"] ?? "";

$messages = [

    "profile_updated" => [
        "success",
        "Your profile information was updated successfully."
    ],

    "password_updated" => [
        "success",
        "Your password was changed successfully."
    ],

    "invalid_password" => [
        "danger",
        "Your current password is incorrect."
    ],

    "duplicate_email" => [
        "danger",
        "This email address is already associated with another account."
    ],

    "invalid_name" => [
        "danger",
        "Please enter a valid name between 2 and 100 characters."
    ],

    "invalid_email" => [
        "danger",
        "Please enter a valid email address."
    ],

    "password_mismatch" => [
        "danger",
        "The new passwords do not match."
    ],

    "weak_password" => [
        "danger",
        "Your new password must contain at least 12 characters and no more than 72 bytes."
    ],

    "same_password" => [
        "warning",
        "Your new password must be different from your current password."
    ],

    "error" => [
        "danger",
        "Unable to complete your request. Please try again."
    ]

];

$message = is_string($result)
    ? ($messages[$result] ?? null)
    : null;

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Account Settings | AssetFlow</title>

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

        /* PAGE FOUNDATION */

        .account-page {
            width: 100%;
            max-width: 100%;
            min-width: 0;
        }

        /* ACCOUNT OVERVIEW */

        .account-overview {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 24px;
            padding: 24px;
            margin-bottom: 24px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
        }

        .account-identity {
            display: flex;
            align-items: center;
            gap: 18px;
            min-width: 0;
        }

        .account-avatar {
            display: flex;
            align-items: center;
            justify-content: center;
            flex: 0 0 68px;
            width: 68px;
            height: 68px;
            background: #dbeafe;
            color: #1d4ed8;
            border-radius: 50%;
            font-size: 1.5rem;
            font-weight: 700;
        }

        .account-identity-details {
            min-width: 0;
            overflow-wrap: anywhere;
        }

        .account-name {
            color: #0f172a;
            font-size: 1.2rem;
            font-weight: 700;
            margin-bottom: 4px;
        }

        .account-email {
            color: #64748b;
            font-size: 0.85rem;
            margin-bottom: 10px;
            overflow-wrap: anywhere;
        }

        .account-badges {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 8px;
        }

        .account-role-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 5px 10px;
            background: #eff6ff;
            color: #1d4ed8;
            border-radius: 7px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .account-active-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 5px 10px;
            background: #dcfce7;
            color: #15803d;
            border-radius: 7px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .account-metadata {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 28px;
        }

        .account-metadata-item {
            min-width: 90px;
        }

        .account-metadata-label {
            color: #64748b;
            font-size: 0.75rem;
            margin-bottom: 5px;
        }

        .account-metadata-value {
            color: #0f172a;
            font-size: 0.9rem;
            font-weight: 600;
            overflow-wrap: anywhere;
        }

        /* SETTINGS GRID */

        .account-settings-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            align-items: stretch;
            gap: 24px;
            margin-bottom: 24px;
        }

        .account-settings-card {
            display: flex;
            flex-direction: column;
            min-width: 0;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            overflow: hidden;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
        }

        .account-card-header {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 20px 24px;
            border-bottom: 1px solid #e2e8f0;
        }

        .account-card-icon {
            display: flex;
            align-items: center;
            justify-content: center;
            flex: 0 0 44px;
            width: 44px;
            height: 44px;
            border-radius: 11px;
            background: #eff6ff;
            color: #2563eb;
            font-size: 1.2rem;
        }

        .account-card-icon.security {
            background: #ccfbf1;
            color: #0f766e;
        }

        .account-card-title {
            color: #0f172a;
            font-size: 1rem;
            font-weight: 600;
            margin-bottom: 4px;
        }

        .account-card-description {
            color: #64748b;
            font-size: 0.8rem;
            line-height: 1.5;
            margin: 0;
        }

        .account-settings-card form {
            display: flex;
            flex-direction: column;
            flex: 1;
            min-width: 0;
        }

        .account-card-body {
            flex: 1;
            padding: 24px;
        }

        .account-field {
            min-width: 0;
            margin-bottom: 20px;
        }

        .account-field .form-label {
            color: #334155;
            font-size: 0.85rem;
            font-weight: 600;
            margin-bottom: 8px;
        }

        .account-field .form-control {
            min-width: 0;
            min-height: 44px;
        }

        .account-field .form-text {
            color: #64748b;
            font-size: 0.75rem;
            line-height: 1.5;
            margin-top: 7px;
        }

        /* PASSWORD VISIBILITY */

        .account-password-group {
            flex-wrap: nowrap;
        }

        .account-password-group .form-control {
            min-width: 0;
        }

        .account-password-group .btn {
            flex: 0 0 44px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: #64748b;
            background: #ffffff;
            border-color: #cbd5e1;
        }

        .account-password-group .btn:hover {
            background: #f1f5f9;
            color: #2563eb;
        }

        /* PASSWORD CONFIRMATION */

        #passwordMatch {
            min-height: 18px;
        }

        /* INFORMATION PANELS */

        .account-notice {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            padding: 14px;
            background: #eff6ff;
            border: 1px solid #dbeafe;
            border-radius: 10px;
            color: #475569;
            font-size: 0.8rem;
            line-height: 1.6;
        }

        .account-notice > i {
            flex-shrink: 0;
            color: #2563eb;
            font-size: 1rem;
        }

        .account-notice-title {
            color: #1e40af;
            font-weight: 600;
            margin-bottom: 4px;
        }

        .account-card-footer {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 10px;
            padding: 16px 24px;
            background: #f8fafc;
            border-top: 1px solid #e2e8f0;
        }

        .account-card-footer .btn {
            min-height: 42px;
        }

        /* SECURITY INFORMATION */

        .account-security-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 24px;
        }

        .account-security-card {
            display: flex;
            align-items: flex-start;
            gap: 14px;
            min-width: 0;
            padding: 20px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
        }

        .account-security-icon {
            display: flex;
            align-items: center;
            justify-content: center;
            flex: 0 0 38px;
            width: 38px;
            height: 38px;
            border-radius: 10px;
            background: #f1f5f9;
            color: #475569;
            font-size: 1rem;
        }

        .account-security-title {
            color: #0f172a;
            font-size: 0.875rem;
            font-weight: 600;
            margin-bottom: 5px;
        }

        .account-security-description {
            color: #64748b;
            font-size: 0.8rem;
            line-height: 1.6;
            margin: 0;
        }

        .account-security-description ul {
            padding-left: 17px;
            margin: 0;
        }

        .account-security-description li {
            margin-bottom: 3px;
        }

        .account-security-description li:last-child {
            margin-bottom: 0;
        }

        /* TABLET */

        @media (max-width: 1199.98px) {

            .account-settings-grid,
            .account-security-grid {
                gap: 16px;
            }

            .account-card-header,
            .account-card-body {
                padding: 20px;
            }

            .account-card-footer {
                padding: 16px 20px;
            }
        }

        /* MOBILE */

        @media (max-width: 767.98px) {

            .account-page {
                width: 100%;
                max-width: 100%;
                min-width: 0;
            }

            .account-page .page-actions,
            .account-page .page-actions .btn {
                width: 100%;
            }

            .account-overview {
                flex-direction: column;
                align-items: stretch;
                gap: 18px;
                padding: 18px;
                margin-bottom: 18px;
            }

            .account-identity {
                gap: 12px;
            }

            .account-avatar {
                flex: 0 0 54px;
                width: 54px;
                height: 54px;
                font-size: 1.2rem;
            }

            .account-name {
                font-size: 1.05rem;
            }

            .account-email {
                font-size: 0.8rem;
            }

            .account-metadata {
                display: grid;
                grid-template-columns:
                    repeat(2, minmax(0, 1fr));
                gap: 12px;
                padding-top: 16px;
                border-top: 1px solid #e2e8f0;
            }

            .account-metadata-item {
                min-width: 0;
            }

            .account-settings-grid,
            .account-security-grid {
                grid-template-columns: minmax(0, 1fr);
                gap: 16px;
            }

            .account-card-header {
                padding: 16px;
                gap: 10px;
            }

            .account-card-icon {
                flex: 0 0 38px;
                width: 38px;
                height: 38px;
                font-size: 1rem;
            }

            .account-card-body {
                padding: 16px;
            }

            .account-card-footer {
                padding: 16px;
            }

            .account-card-footer .btn {
                width: 100%;
            }

            .account-field {
                margin-bottom: 18px;
            }

            .account-security-card {
                padding: 16px;
            }
        }

    </style>

</head>

<body>

<div class="app-shell">

    <?php require __DIR__ . "/includes/sidebar.php"; ?>

    <div class="app-main">

        <?php require __DIR__ . "/includes/header.php"; ?>

        <main class="app-content account-page"
              id="mainContent">

            <!-- PAGE HEADING -->

            <div class="page-heading">

                <div class="page-heading-content">

                    <div class="small text-muted mb-2">

                        Preferences

                    </div>

                    <h1 class="page-title">

                        Account Settings

                    </h1>

                    <p class="page-description">

                        Manage your personal information
                        and account security.

                    </p>

                </div>

                <div class="page-actions">

                    <a href="<?= escapeHtml($dashboard) ?>"
                       class="btn btn-outline-secondary">

                        <i class="bi bi-arrow-left me-2"
                           aria-hidden="true"></i>

                        Back to Dashboard

                    </a>

                </div>

            </div>

            <!-- ACCOUNT FEEDBACK -->

            <?php if ($message !== null): ?>

                <div class="alert alert-<?= escapeHtml($message[0]) ?>
                            alert-dismissible fade show"
                     role="alert">

                    <i class="bi bi-<?= $message[0] === "success"
                        ? "check-circle"
                        : "exclamation-circle" ?> me-2"
                       aria-hidden="true"></i>

                    <?= escapeHtml($message[1]) ?>

                    <button type="button"
                            class="btn-close"
                            data-bs-dismiss="alert"
                            aria-label="Close">
                    </button>

                </div>

            <?php endif; ?>

            <!-- ACCOUNT OVERVIEW -->

            <section class="account-overview"
                     aria-label="Account overview">

                <div class="account-identity">

                    <div class="account-avatar"
                         aria-hidden="true">

                        <?= escapeHtml($initials) ?>

                    </div>

                    <div class="account-identity-details">

                        <div class="account-name">

                            <?= escapeHtml($user["name"]) ?>

                        </div>

                        <div class="account-email">

                            <?= escapeHtml($user["email"]) ?>

                        </div>

                        <div class="account-badges">

                            <span class="account-role-badge">

                                <i class="bi bi-person-badge"
                                   aria-hidden="true"></i>

                                <?= escapeHtml($user["role"]) ?>

                            </span>

                            <span class="account-active-badge">

                                <i class="bi bi-check-circle"
                                   aria-hidden="true"></i>

                                Active

                            </span>

                        </div>

                    </div>

                </div>

                <div class="account-metadata">

                    <div class="account-metadata-item">

                        <div class="account-metadata-label">

                            Account ID

                        </div>

                        <div class="account-metadata-value">

                            #<?= (int) $user["user_id"] ?>

                        </div>

                    </div>

                    <div class="account-metadata-item">

                        <div class="account-metadata-label">

                            Account Role

                        </div>

                        <div class="account-metadata-value">

                            <?= escapeHtml($user["role"]) ?>

                        </div>

                    </div>

                    <div class="account-metadata-item">

                        <div class="account-metadata-label">

                            Account Status

                        </div>

                        <div class="account-metadata-value text-success">

                            Active

                        </div>

                    </div>

                </div>

            </section>

            <!-- ACCOUNT SETTINGS GRID -->

            <div class="account-settings-grid">

                <!-- PERSONAL INFORMATION -->

                <section class="account-settings-card"
                         aria-labelledby="profileTitle">

                    <div class="account-card-header">

                        <div class="account-card-icon"
                             aria-hidden="true">

                            <i class="bi bi-person"></i>

                        </div>

                        <div>

                            <h2 class="account-card-title"
                                id="profileTitle">

                                Personal Information

                            </h2>

                            <p class="account-card-description">

                                Update your name and email address.

                            </p>

                        </div>

                    </div>

                    <form action="actions/update_profile.php"
                          method="POST">

                        <input type="hidden"
                               name="csrf_token"
                               value="<?= escapeHtml($token) ?>">

                        <div class="account-card-body">

                            <!-- FULL NAME -->

                            <div class="account-field">

                                <label for="fullName"
                                       class="form-label">

                                    Full Name

                                </label>

                                <input type="text"
                                       class="form-control"
                                       id="fullName"
                                       name="name"
                                       minlength="2"
                                       maxlength="100"
                                       autocomplete="name"
                                       value="<?= escapeHtml($user["name"]) ?>"
                                       required>

                            </div>

                            <!-- EMAIL ADDRESS -->

                            <div class="account-field">

                                <label for="email"
                                       class="form-label">

                                    Email Address

                                </label>

                                <input type="email"
                                       class="form-control"
                                       id="email"
                                       name="email"
                                       maxlength="100"
                                       autocomplete="email"
                                       value="<?= escapeHtml($user["email"]) ?>"
                                       aria-describedby="emailHelp"
                                       required>

                                <div class="form-text"
                                     id="emailHelp">

                                    This email address is used
                                    to sign in to your account.

                                </div>

                            </div>

                            <!-- CURRENT PASSWORD -->

                            <div class="account-field">

                                <label for="profilePassword"
                                       class="form-label">

                                    Current Password

                                </label>

                                <div class="input-group account-password-group">

                                    <input type="password"
                                           class="form-control"
                                           id="profilePassword"
                                           name="current_password"
                                           autocomplete="current-password"
                                           placeholder="Enter current password"
                                           aria-describedby="profilePasswordHelp"
                                           required>

                                    <button type="button"
                                            class="btn btn-outline-secondary"
                                            data-password-target="profilePassword"
                                            aria-label="Show password"
                                            aria-pressed="false">

                                        <i class="bi bi-eye"
                                           aria-hidden="true"></i>

                                    </button>

                                </div>

                                <div class="form-text"
                                     id="profilePasswordHelp">

                                    Confirm your identity before
                                    updating account information.

                                </div>

                            </div>

                            <!-- ROLE INFORMATION -->

                            <div class="account-notice">

                                <i class="bi bi-info-circle"
                                   aria-hidden="true"></i>

                                <div>

                                    <div class="account-notice-title">

                                        Account Permissions

                                    </div>

                                    Your assigned role and system
                                    permissions can only be changed
                                    through authorized administrator
                                    operations.

                                </div>

                            </div>

                        </div>

                        <div class="account-card-footer">

                            <button type="submit"
                                    class="btn btn-primary">

                                <i class="bi bi-check-lg me-1"
                                   aria-hidden="true"></i>

                                Save Profile

                            </button>

                        </div>

                    </form>

                </section>

                <!-- CHANGE PASSWORD -->

                <section class="account-settings-card"
                         aria-labelledby="passwordTitle">

                    <div class="account-card-header">

                        <div class="account-card-icon security"
                             aria-hidden="true">

                            <i class="bi bi-shield-lock"></i>

                        </div>

                        <div>

                            <h2 class="account-card-title"
                                id="passwordTitle">

                                Change Password

                            </h2>

                            <p class="account-card-description">

                                Protect your account with a strong password.

                            </p>

                        </div>

                    </div>

                    <form action="actions/change_password.php"
                          method="POST"
                          id="passwordForm">

                        <input type="hidden"
                               name="csrf_token"
                               value="<?= escapeHtml($token) ?>">

                        <div class="account-card-body">

                            <!-- CURRENT PASSWORD -->

                            <div class="account-field">

                                <label for="currentPassword"
                                       class="form-label">

                                    Current Password

                                </label>

                                <div class="input-group account-password-group">

                                    <input type="password"
                                           class="form-control"
                                           id="currentPassword"
                                           name="current_password"
                                           autocomplete="current-password"
                                           placeholder="Enter current password"
                                           required>

                                    <button type="button"
                                            class="btn btn-outline-secondary"
                                            data-password-target="currentPassword"
                                            aria-label="Show password"
                                            aria-pressed="false">

                                        <i class="bi bi-eye"
                                           aria-hidden="true"></i>

                                    </button>

                                </div>

                            </div>

                            <!-- NEW PASSWORD -->

                            <div class="account-field">

                                <label for="newPassword"
                                       class="form-label">

                                    New Password

                                </label>

                                <div class="input-group account-password-group">

                                    <input type="password"
                                           class="form-control"
                                           id="newPassword"
                                           name="new_password"
                                           minlength="12"
                                           maxlength="72"
                                           autocomplete="new-password"
                                           placeholder="Enter new password"
                                           aria-describedby="newPasswordHelp"
                                           required>

                                    <button type="button"
                                            class="btn btn-outline-secondary"
                                            data-password-target="newPassword"
                                            aria-label="Show password"
                                            aria-pressed="false">

                                        <i class="bi bi-eye"
                                           aria-hidden="true"></i>

                                    </button>

                                </div>

                                <div class="form-text"
                                     id="newPasswordHelp">

                                    Use at least 12 characters.
                                    Maximum length is 72 bytes.

                                </div>

                            </div>

                            <!-- CONFIRM NEW PASSWORD -->

                            <div class="account-field">

                                <label for="confirmPassword"
                                       class="form-label">

                                    Confirm New Password

                                </label>

                                <div class="input-group account-password-group">

                                    <input type="password"
                                           class="form-control"
                                           id="confirmPassword"
                                           name="confirm_password"
                                           minlength="12"
                                           maxlength="72"
                                           autocomplete="new-password"
                                           placeholder="Confirm new password"
                                           aria-describedby="passwordMatch"
                                           required>

                                    <button type="button"
                                            class="btn btn-outline-secondary"
                                            data-password-target="confirmPassword"
                                            aria-label="Show password"
                                            aria-pressed="false">

                                        <i class="bi bi-eye"
                                           aria-hidden="true"></i>

                                    </button>

                                </div>

                                <div id="passwordMatch"
                                     class="form-text"
                                     aria-live="polite">

                                </div>

                            </div>

                            <!-- PASSWORD NOTICE -->

                            <div class="account-notice">

                                <i class="bi bi-shield-check"
                                   aria-hidden="true"></i>

                                <div>

                                    <div class="account-notice-title">

                                        Secure Password Update

                                    </div>

                                    Your current password is required
                                    to authorize this change. Your new
                                    password must be different from
                                    your existing password.

                                </div>

                            </div>

                        </div>

                        <div class="account-card-footer">

                            <button type="submit"
                                    class="btn btn-primary">

                                <i class="bi bi-key me-1"
                                   aria-hidden="true"></i>

                                Change Password

                            </button>

                        </div>

                    </form>

                </section>

            </div>

            <!-- SECURITY INFORMATION -->

            <h2 class="section-title mb-3">

                Account Security

            </h2>

            <div class="account-security-grid">

                <!-- PASSWORD GUIDANCE -->

                <section class="account-security-card">

                    <div class="account-security-icon"
                         aria-hidden="true">

                        <i class="bi bi-shield-check"></i>

                    </div>

                    <div>

                        <h3 class="account-security-title">

                            Password Best Practices

                        </h3>

                        <div class="account-security-description">

                            <ul>

                                <li>
                                    Use at least 12 characters.
                                </li>

                                <li>
                                    Avoid easily guessed passwords.
                                </li>

                                <li>
                                    Do not reuse passwords from
                                    other accounts.
                                </li>

                                <li>
                                    Never share your password.
                                </li>

                            </ul>

                        </div>

                    </div>

                </section>

                <!-- SESSION SECURITY -->

                <section class="account-security-card">

                    <div class="account-security-icon"
                         aria-hidden="true">

                        <i class="bi bi-clock-history"></i>

                    </div>

                    <div>

                        <h3 class="account-security-title">

                            Session Protection

                        </h3>

                        <p class="account-security-description">

                            For your security, inactive sessions
                            automatically expire after 30 minutes.
                            Always sign out when using a shared
                            or public computer.

                        </p>

                    </div>

                </section>

            </div>

        </main>

        <?php require __DIR__ . "/includes/footer.php"; ?>

    </div>

</div>

<!-- =====================================================
     ACCOUNT SETTINGS INTERACTIONS
====================================================== -->

<script>

document.addEventListener("DOMContentLoaded", function () {

    /* SHOW AND HIDE PASSWORDS */

    document.querySelectorAll(
        "[data-password-target]"
    ).forEach(function (button) {

        button.addEventListener("click", function () {

            const input = document.getElementById(
                button.dataset.passwordTarget
            );

            const icon = button.querySelector("i");

            const showPassword =
                input.type === "password";

            input.type = showPassword
                ? "text"
                : "password";

            icon.className = showPassword
                ? "bi bi-eye-slash"
                : "bi bi-eye";

            button.setAttribute(
                "aria-label",
                showPassword
                    ? "Hide password"
                    : "Show password"
            );

            button.setAttribute(
                "aria-pressed",
                String(showPassword)
            );

        });

    });

    /* PASSWORD CONFIRMATION */

    const newPassword =
        document.getElementById("newPassword");

    const confirmPassword =
        document.getElementById("confirmPassword");

    const passwordMatch =
        document.getElementById("passwordMatch");

    function validatePasswordMatch() {

        confirmPassword.setCustomValidity("");

        if (confirmPassword.value === "") {

            passwordMatch.textContent = "";

            passwordMatch.className = "form-text";

            return;

        }

        if (newPassword.value === confirmPassword.value) {

            passwordMatch.textContent =
                "Passwords match.";

            passwordMatch.className =
                "form-text text-success";

        } else {

            passwordMatch.textContent =
                "Passwords do not match.";

            passwordMatch.className =
                "form-text text-danger";

            confirmPassword.setCustomValidity(
                "The passwords do not match."
            );

        }

    }

    /* PASSWORD LENGTH VALIDATION */

    function validatePasswordLength() {

        newPassword.setCustomValidity("");

        if (newPassword.value === "") {
            return;
        }

        const characterLength =
            Array.from(newPassword.value).length;

        const byteLength =
            new TextEncoder().encode(
                newPassword.value
            ).length;

        if (characterLength < 12) {

            newPassword.setCustomValidity(
                "Use at least 12 characters."
            );

        } else if (byteLength > 72) {

            newPassword.setCustomValidity(
                "Your password cannot exceed 72 bytes."
            );

        }

    }

    newPassword.addEventListener("input", function () {

        validatePasswordLength();

        validatePasswordMatch();

    });

    confirmPassword.addEventListener(
        "input",
        validatePasswordMatch
    );

    validatePasswordLength();

    validatePasswordMatch();

});

</script>

</body>

</html>