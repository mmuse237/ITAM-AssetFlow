<?php

require_once __DIR__ . "/config/auth.php";

$admin = requireRole("Administrator");
$name = $admin["name"];
$pageTitle = "User Management";
$activePage = "admin_users.php";
$adminId = currentUserId();

$validRoles = [
    "Employee",
    "Manager",
    "IT Staff",
    "Administrator"
];

$error = "";

$messages = [
    "created" => "User account created successfully.",
    "updated" => "User information updated successfully.",
    "activated" => "User account activated successfully.",
    "deactivated" => "User account deactivated successfully.",
    "password_reset" => "Password reset successfully."
];

$result = $_GET["result"] ?? "";

$success = is_string($result)
    ? ($messages[$result] ?? "")
    : "";

/* =========================================================
   VALIDATION AND MANAGEMENT HELPERS
========================================================= */

function userFormText($field) {
    $value = $_POST[$field] ?? "";
    return is_string($value) ? trim($value) : "";
}

function validateUserInformation($name, $email, $role, $validRoles) {

    if ($name === "" || strlen($name) > 100) {
        throw new DomainException(
            "Enter a valid name of up to 100 characters."
        );
    }

    if (
        !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        strlen($email) > 100
    ) {
        throw new DomainException(
            "Enter a valid email address."
        );
    }

    if (!in_array($role, $validRoles, true)) {
        throw new DomainException(
            "Select a valid user role."
        );
    }
}

function validateUserPassword($password) {

    if (!isValidPassword($password)) {

        throw new DomainException(
            "Password must contain at least 12 characters " .
            "and must not exceed 72 bytes."
        );

    }

}

function redirectUserManagement($result) {
    header(
        "Location: admin_users.php?result=" .
        urlencode($result)
    );
    exit;
}

function userInitials($name) {

    $parts = preg_split(
        '/\s+/u',
        trim($name),
        -1,
        PREG_SPLIT_NO_EMPTY
    );

    $initials = "";

    foreach (array_slice($parts ?: [], 0, 2) as $part) {
        $initials .= mb_substr($part, 0, 1);
    }

    return mb_strtoupper($initials ?: "U");
}

/* =========================================================
   PROCESS MANAGEMENT OPERATIONS
========================================================= */

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    requireCsrfToken();

    $action = userFormText("action");
    $transactionStarted = false;

    try {

        /* CREATE USER */

        if ($action === "create") {

            $name = userFormText("name");
            $email = userFormText("email");
            $role = userFormText("role");
            $password = $_POST["password"] ?? "";

            validateUserInformation(
                $name,
                $email,
                $role,
                $validRoles
            );

            validateUserPassword($password);

            $passwordHash = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            $stmt = $conn->prepare("
                INSERT INTO users (
                    name,
                    email,
                    password_hash,
                    role,
                    is_active
                )
                VALUES (?, ?, ?, ?, 1)
            ");

            $stmt->bind_param(
                "ssss",
                $name,
                $email,
                $passwordHash,
                $role
            );

            if (!$stmt->execute()) {
                throw new RuntimeException(
                    "Unable to create user."
                );
            }

            $stmt->close();

            redirectUserManagement("created");
        }

        /* VALIDATE EXISTING ACCOUNT */

        $userId = filter_var(
            $_POST["user_id"] ?? null,
            FILTER_VALIDATE_INT
        );

        if (!$userId || $userId < 1) {
            throw new DomainException(
                "Invalid user account."
            );
        }

        $conn->begin_transaction();
        $transactionStarted = true;

        $stmt = $conn->prepare("
            SELECT
                user_id,
                name,
                email,
                role,
                is_active
            FROM users
            WHERE user_id = ?
            FOR UPDATE
        ");

        $stmt->bind_param("i", $userId);
        $stmt->execute();

        $targetUser = $stmt
            ->get_result()
            ->fetch_assoc();

        $stmt->close();

        if (!$targetUser) {
            throw new DomainException(
                "User account not found."
            );
        }

        /* PROTECT OTHER ADMINISTRATORS */

        if (
            $targetUser["role"] === "Administrator" &&
            $userId !== $adminId
        ) {
            throw new DomainException(
                "Other administrator accounts cannot be modified."
            );
        }

        /* UPDATE USER */

        if ($action === "update") {

            $name = userFormText("name");
            $email = userFormText("email");
            $role = userFormText("role");

            validateUserInformation(
                $name,
                $email,
                $role,
                $validRoles
            );

            if (
                $userId === $adminId &&
                $role !== "Administrator"
            ) {
                throw new DomainException(
                    "You cannot change your own administrator role."
                );
            }

            if (
                $targetUser["role"] === "Employee" &&
                $role !== "Employee"
            ) {

                $stmt = $conn->prepare("
                    SELECT COUNT(*) AS total
                    FROM asset_assignments
                    WHERE user_id = ?
                    AND assignment_status = 'Active'
                ");

                $stmt->bind_param("i", $userId);
                $stmt->execute();

                $activeAssignments = $stmt
                    ->get_result()
                    ->fetch_assoc();

                $stmt->close();

                if ((int) $activeAssignments["total"] > 0) {
                    throw new DomainException(
                        "Return the employee's assigned equipment before changing their role."
                    );
                }
            }

            $stmt = $conn->prepare("
                UPDATE users
                SET
                    name = ?,
                    email = ?,
                    role = ?
                WHERE user_id = ?
            ");

            $stmt->bind_param(
                "sssi",
                $name,
                $email,
                $role,
                $userId
            );

            if (!$stmt->execute()) {
                throw new RuntimeException(
                    "Unable to update user."
                );
            }

            $stmt->close();

            $conn->commit();
            $transactionStarted = false;

            redirectUserManagement("updated");
        }

        /* ACTIVATE OR DEACTIVATE ACCOUNT */

        if ($action === "toggle_status") {

            if ($userId === $adminId) {
                throw new DomainException(
                    "You cannot deactivate your own account."
                );
            }

            $newStatus =
                (int) $targetUser["is_active"] === 1
                ? 0
                : 1;

            $stmt = $conn->prepare("
                UPDATE users
                SET is_active = ?
                WHERE user_id = ?
            ");

            $stmt->bind_param(
                "ii",
                $newStatus,
                $userId
            );

            if (!$stmt->execute()) {
                throw new RuntimeException(
                    "Unable to update account status."
                );
            }

            $stmt->close();

            $conn->commit();
            $transactionStarted = false;

            redirectUserManagement(
                $newStatus === 1
                    ? "activated"
                    : "deactivated"
            );
        }

        /* RESET PASSWORD */

        if ($action === "reset_password") {

            $password = $_POST["password"] ?? "";

            validateUserPassword($password);

            if ($userId === $adminId) {

                $currentPassword =
                    $_POST["current_password"] ?? "";

                $stmt = $conn->prepare("
                    SELECT password_hash
                    FROM users
                    WHERE user_id = ?
                ");

                $stmt->bind_param("i", $userId);
                $stmt->execute();

                $account = $stmt
                    ->get_result()
                    ->fetch_assoc();

                $stmt->close();

                if (
                    !is_string($currentPassword) ||
                    !password_verify(
                        $currentPassword,
                        $account["password_hash"]
                    )
                ) {
                    throw new DomainException(
                        "Your current password is incorrect."
                    );
                }
            }

            $passwordHash = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            $stmt = $conn->prepare("
                UPDATE users
                SET password_hash = ?
                WHERE user_id = ?
            ");

            $stmt->bind_param(
                "si",
                $passwordHash,
                $userId
            );

            if (!$stmt->execute()) {
                throw new RuntimeException(
                    "Unable to reset password."
                );
            }

            $stmt->close();

            $conn->commit();
            $transactionStarted = false;

            redirectUserManagement("password_reset");
        }

        throw new DomainException(
            "Invalid management operation."
        );

    } catch (mysqli_sql_exception $e) {

        if ($transactionStarted) {
            $conn->rollback();
        }

        if ((int) $e->getCode() === 1062) {

            $error = "This email address is already registered.";

        } else {

            error_log($e->getMessage());

            $error = "A database error occurred. Please try again.";
        }

    } catch (DomainException $e) {

        if ($transactionStarted) {
            $conn->rollback();
        }

        $error = $e->getMessage();

    } catch (Throwable $e) {

        if ($transactionStarted) {
            $conn->rollback();
        }

        error_log($e->getMessage());

        $error = "Unable to complete the operation.";
    }
}

$name = $admin["name"];

/* =========================================================
   DATABASE RECORDS AND STATISTICS
========================================================= */

$users = $conn->query("
    SELECT
        user_id,
        name,
        email,
        role,
        is_active,
        created_at,
        updated_at
    FROM users
    ORDER BY user_id ASC
")->fetch_all(MYSQLI_ASSOC);

$stats = $conn->query("
    SELECT
        COUNT(*) AS total_users,
        COALESCE(SUM(is_active = 1), 0)
            AS active_users,
        COALESCE(SUM(is_active = 0), 0)
            AS inactive_users,
        COALESCE(SUM(role = 'Administrator'), 0)
            AS administrators
    FROM users
")->fetch_assoc();

$cards = [

    [
        "label" => "Total Users",
        "value" => $stats["total_users"],
        "icon" => "people",
        "color" => "primary",
        "description" => "Registered accounts"
    ],

    [
        "label" => "Active Accounts",
        "value" => $stats["active_users"],
        "icon" => "person-check",
        "color" => "success",
        "description" => "Accounts with system access"
    ],

    [
        "label" => "Inactive Accounts",
        "value" => $stats["inactive_users"],
        "icon" => "person-dash",
        "color" => "danger",
        "description" => "Accounts without access"
    ],

    [
        "label" => "Administrators",
        "value" => $stats["administrators"],
        "icon" => "shield-check",
        "color" => "teal",
        "description" => "Administrative accounts"
    ]

];

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>User Management | AssetFlow</title>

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

        .users-page {
            width: 100%;
            max-width: 100%;
            min-width: 0;
        }

        /* STATISTICS */

        .users-stats-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 16px;
            margin-bottom: 24px;
        }

        .users-stat-card {
            display: grid;
            grid-template-columns: minmax(0, 1fr) 42px;
            grid-template-rows: auto auto;
            align-items: start;
            column-gap: 12px;
            row-gap: 10px;
            min-width: 0;
            min-height: 126px;
            padding: 18px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
        }

        .users-stat-content {
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            gap: 10px;
            min-width: 0;
        }

        .users-stat-label {
            color: #64748b;
            font-size: 0.85rem;
            font-weight: 500;
            line-height: 1.4;
            overflow-wrap: anywhere;
        }

        .users-stat-value {
            color: #0f172a;
            font-size: 2rem;
            font-weight: 700;
            line-height: 1;
            font-variant-numeric: tabular-nums;
        }

        .users-stat-description {
            grid-column: 1 / -1;
            color: #64748b;
            font-size: 0.75rem;
            line-height: 1.4;
        }

        .users-stat-icon {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 42px;
            height: 42px;
            border-radius: 11px;
            font-size: 1.15rem;
        }

        .users-icon-primary {
            background: #eff6ff;
            color: #2563eb;
        }

        .users-icon-success {
            background: #dcfce7;
            color: #15803d;
        }

        .users-icon-danger {
            background: #fee2e2;
            color: #b91c1c;
        }

        .users-icon-teal {
            background: #ccfbf1;
            color: #0f766e;
        }

        /* USER DIRECTORY */

        .users-directory {
            width: 100%;
            min-width: 0;
            max-width: 100%;
        }

        .users-directory-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
        }

        .users-filter-toolbar {
            display: flex;
            align-items: flex-end;
            flex-wrap: wrap;
            gap: 12px;
        }

        .users-search-field {
            flex: 2 1 220px;
            min-width: 0;
        }

        .users-filter-field {
            flex: 1 1 150px;
            min-width: 0;
        }

        .users-clear-button {
            min-height: 42px;
        }

        .users-table {
            width: 100%;
        }

        .users-table td {
            vertical-align: middle;
            overflow-wrap: anywhere;
        }

        .user-identity {
            display: flex;
            align-items: center;
            gap: 10px;
            min-width: 0;
        }

        .user-initials {
            display: flex;
            align-items: center;
            justify-content: center;
            flex: 0 0 36px;
            width: 36px;
            height: 36px;
            background: #eff6ff;
            color: #2563eb;
            border-radius: 50%;
            font-size: 0.8rem;
            font-weight: 700;
        }

        .user-identity-text {
            min-width: 0;
            overflow-wrap: anywhere;
        }

        .user-email {
            color: #64748b;
            font-size: 0.8rem;
            overflow-wrap: anywhere;
            white-space: normal;
        }

        .user-actions {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 6px;
        }

        .user-actions .btn {
            white-space: nowrap;
            font-size: 0.75rem;
        }

        .user-protected {
            color: #64748b;
            font-size: 0.8rem;
        }

        .users-directory [hidden] {
            display: none !important;
        }

        .users-information {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            padding: 16px;
            border: 1px solid #dbeafe;
            border-radius: 12px;
            background: #eff6ff;
            color: #475569;
            font-size: 0.85rem;
        }

        .users-information > i {
            color: #2563eb;
            font-size: 1rem;
        }

        /* MANAGEMENT DIALOGS */

        .user-management-modal .modal-content {
            border: 0;
            border-radius: 16px;
        }

        .user-management-modal .modal-header {
            padding: 20px;
        }

        .user-management-modal .modal-body {
            padding: 20px;
        }

        .user-management-modal .modal-footer {
            padding: 16px 20px;
        }

        .user-management-modal .modal-content > form {
            display: flex;
            flex-direction: column;
            min-height: 0;
        }

        .user-management-modal .modal-body {
            overflow-y: auto;
        }

        .modal-account-summary {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px;
            margin-bottom: 20px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            overflow-wrap: anywhere;
        }

        /* TABLET */

        @media (max-width: 1199.98px) {

            .users-stats-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 14px;
            }

            .users-stat-card {
                min-height: 118px;
                padding: 16px;
            }
        }

        /* MOBILE */

        @media (max-width: 767.98px) {

            .users-page,
            .users-directory,
            .users-directory .table-responsive {
                width: 100%;
                max-width: 100%;
                min-width: 0;
            }

            .users-page .page-actions,
            .users-page .page-actions .btn {
                width: 100%;
            }

            .users-stats-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 10px;
                margin-bottom: 20px;
            }

            .users-stat-card {
                grid-template-columns: minmax(0, 1fr) 30px;
                column-gap: 6px;
                row-gap: 8px;
                min-height: 116px;
                padding: 12px;
                border-radius: 12px;
            }

            .users-stat-content {
                gap: 8px;
            }

            .users-stat-label {
                font-size: 0.75rem;
            }

            .users-stat-value {
                font-size: 1.65rem;
            }

            .users-stat-description {
                font-size: 0.7rem;
            }

            .users-stat-icon {
                width: 30px;
                height: 30px;
                border-radius: 8px;
                font-size: 0.9rem;
            }

            .users-filter-toolbar {
                flex-direction: column;
                align-items: stretch;
            }

            .users-search-field,
            .users-filter-field {
                flex: 0 0 auto;
                width: 100%;
            }

            .users-clear-button {
                width: 100%;
            }

            /* CONVERT TABLE TO MOBILE RECORD CARDS */

            .users-directory .table-responsive {
                position: relative;
                overflow: visible;
                padding: 12px;
            }

            .users-table,
            .users-table tbody {
                display: block;
                width: 100%;
                min-width: 0;
                max-width: 100%;
            }

            .users-table > thead {
                position: absolute;
                top: 0;
                left: 0;
                width: 1px;
                height: 1px;
                max-width: 1px;
                overflow: hidden;
                clip-path: inset(50%);
            }

            .users-table > thead > tr,
            .users-table > thead > tr > th {
                display: block;
                width: 1px;
                min-width: 0;
                max-width: 1px;
                height: 1px;
                padding: 0;
                border: 0;
                overflow: hidden;
                white-space: normal;
            }

            .users-table > tbody > tr {
                display: block;
                width: 100%;
                min-width: 0;
                max-width: 100%;
                padding: 8px 12px;
                margin-bottom: 12px;
                background: #ffffff;
                border: 1px solid #e2e8f0;
                border-radius: 12px;
            }

            .users-table > tbody > tr:last-child {
                margin-bottom: 0;
            }

            .users-table > tbody > tr > td {
                display: grid;
                grid-template-columns:
                    minmax(0, 0.85fr) minmax(0, 1.15fr);
                align-items: center;
                gap: 10px;
                width: 100%;
                min-width: 0;
                max-width: 100%;
                padding: 11px 0;
                border-bottom: 1px solid #e2e8f0;
                text-align: right;
                white-space: normal;
                background: transparent;
                box-shadow: none;
            }

            .users-table > tbody > tr > td::before {
                content: attr(data-label);
                color: #64748b;
                font-size: 0.75rem;
                font-weight: 600;
                text-align: left;
            }

            .users-table > tbody > tr > td > div {
                min-width: 0;
                max-width: 100%;
                overflow-wrap: anywhere;
            }

            .users-table > tbody > tr > td:last-child {
                border-bottom: 0;
            }

            .users-table .identity-cell {
                display: block;
                text-align: left;
                padding-bottom: 14px;
            }

            .users-table .identity-cell::before {
                display: none;
            }

            .users-table .actions-cell {
                grid-template-columns: minmax(0, 1fr);
                text-align: left;
            }

            .user-actions {
                display: flex;
                flex-wrap: wrap;
                gap: 8px;
            }

            .user-actions .btn {
                flex: 1 1 auto;
                min-height: 36px;
            }

            .users-page .badge {
                white-space: normal;
                overflow-wrap: anywhere;
            }
        }

        @media (max-width: 359.98px) {

            .users-stats-grid {
                grid-template-columns: minmax(0, 1fr);
            }
        }

    </style>

</head>

<body>

<div class="app-shell">

    <?php require __DIR__ . "/includes/sidebar.php"; ?>

    <div class="app-main">

        <?php require __DIR__ . "/includes/header.php"; ?>

        <main class="app-content users-page"
              id="mainContent">

            <!-- PAGE HEADING -->

            <div class="page-heading">

                <div class="page-heading-content">

                    <div class="small text-muted mb-2">
                        Administration Workspace
                    </div>

                    <h1 class="page-title">
                        User Management
                    </h1>

                    <p class="page-description">
                        Manage system accounts, assigned roles
                        and account access.
                    </p>

                </div>

                <div class="page-actions">

                    <button type="button"
                            class="btn btn-primary"
                            data-bs-toggle="modal"
                            data-bs-target="#createUserModal">

                        <i class="bi bi-person-plus me-2"
                           aria-hidden="true"></i>

                        Create User

                    </button>

                </div>

            </div>

            <!-- FEEDBACK -->

            <?php if ($success !== ""): ?>

                <div class="alert alert-success alert-dismissible fade show"
                     role="alert">

                    <i class="bi bi-check-circle me-2"></i>

                    <?= escapeHtml($success) ?>

                    <button type="button"
                            class="btn-close"
                            data-bs-dismiss="alert"
                            aria-label="Close">
                    </button>

                </div>

            <?php endif; ?>

            <?php if ($error !== ""): ?>

                <div class="alert alert-danger alert-dismissible fade show"
                     role="alert">

                    <i class="bi bi-exclamation-circle me-2"></i>

                    <?= escapeHtml($error) ?>

                    <button type="button"
                            class="btn-close"
                            data-bs-dismiss="alert"
                            aria-label="Close">
                    </button>

                </div>

            <?php endif; ?>

            <!-- ACCOUNT OVERVIEW -->

            <h2 class="section-title mb-3">
                Account Overview
            </h2>

            <div class="users-stats-grid">

                <?php foreach ($cards as $card): ?>

                    <div class="users-stat-card">

                        <div class="users-stat-content">

                            <div class="users-stat-label">
                                <?= escapeHtml($card["label"]) ?>
                            </div>

                            <div class="users-stat-value">
                                <?= (int) $card["value"] ?>
                            </div>

                        </div>

                        <div class="users-stat-icon users-icon-<?=
                            escapeHtml($card["color"])
                        ?>">

                            <i class="bi bi-<?=
                                escapeHtml($card["icon"])
                            ?>" aria-hidden="true"></i>

                        </div>

                        <div class="users-stat-description">

                            <?= escapeHtml($card["description"]) ?>

                        </div>

                    </div>

                <?php endforeach; ?>

            </div>

            <!-- USER DIRECTORY -->

            <section class="card users-directory mb-4">

                <div class="card-header users-directory-header">

                    <div>

                        <h2 class="section-title mb-1">
                            User Directory
                        </h2>

                        <p class="small text-muted mb-0">
                            View and manage registered system users.
                        </p>

                    </div>

                    <span id="userCount"
                          class="small text-muted"
                          aria-live="polite">

                        <?= count($users) ?> users

                    </span>

                </div>

                <!-- SEARCH AND FILTERS -->

                <div class="card-body">

                    <div class="users-filter-toolbar">

                        <div class="users-search-field">

                            <label for="userSearch"
                                   class="form-label small">

                                Search Users

                            </label>

                            <div class="search-input-wrapper">

                                <i class="bi bi-search"
                                   aria-hidden="true"></i>

                                <input type="search"
                                       id="userSearch"
                                       class="form-control"
                                       placeholder="Name, email or user ID">

                            </div>

                        </div>

                        <div class="users-filter-field">

                            <label for="roleFilter"
                                   class="form-label small">

                                Role

                            </label>

                            <select id="roleFilter"
                                    class="form-select">

                                <option value="">All Roles</option>

                                <?php foreach ($validRoles as $role): ?>

                                    <option value="<?= escapeHtml($role) ?>">

                                        <?= escapeHtml($role) ?>

                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>

                        <div class="users-filter-field">

                            <label for="statusFilter"
                                   class="form-label small">

                                Account Status

                            </label>

                            <select id="statusFilter"
                                    class="form-select">

                                <option value="">All Statuses</option>
                                <option value="Active">Active</option>
                                <option value="Inactive">Inactive</option>

                            </select>

                        </div>

                        <button type="button"
                                id="clearUserFilters"
                                class="btn btn-outline-secondary users-clear-button">

                            <i class="bi bi-arrow-counterclockwise me-1"></i>

                            Clear Filters

                        </button>

                    </div>

                </div>

                <!-- USER TABLE -->

                <div class="table-responsive"
                     id="userTableWrapper">

                    <table class="table table-hover align-middle users-table mb-0">

                        <thead>

                            <tr>

                                <th scope="col">User</th>
                                <th scope="col">ID</th>
                                <th scope="col">Role</th>
                                <th scope="col">Status</th>
                                <th scope="col">Actions</th>

                            </tr>

                        </thead>

                        <tbody id="userTable">

                        <?php foreach ($users as $user): ?>

                            <?php

                            $id = (int) $user["user_id"];

                            $isSelf = $id === $adminId;

                            $isActive =
                                (int) $user["is_active"] === 1;

                            $isProtected =
                                $user["role"] === "Administrator" &&
                                !$isSelf;

                            ?>

                            <tr class="user-row"
                                data-id="<?= $id ?>"
                                data-name="<?= escapeHtml($user["name"]) ?>"
                                data-email="<?= escapeHtml($user["email"]) ?>"
                                data-role="<?= escapeHtml($user["role"]) ?>"
                                data-status="<?= $isActive ? "Active" : "Inactive" ?>">

                                <td class="identity-cell"
                                    data-label="User">

                                    <div class="user-identity">

                                        <div class="user-initials"
                                             aria-hidden="true">

                                            <?= escapeHtml(
                                                userInitials($user["name"])
                                            ) ?>

                                        </div>

                                        <div class="user-identity-text">

                                            <div class="fw-semibold">

                                                <?= escapeHtml($user["name"]) ?>

                                                <?php if ($isSelf): ?>

                                                    <span class="badge bg-light text-dark ms-1">
                                                        You
                                                    </span>

                                                <?php endif; ?>

                                            </div>

                                            <div class="user-email">

                                                <?= escapeHtml($user["email"]) ?>

                                            </div>

                                        </div>

                                    </div>

                                </td>

                                <td data-label="User ID">

                                    <div class="fw-medium">
                                        #<?= $id ?>
                                    </div>

                                </td>

                                <td data-label="Role">

                                    <div>

                                        <span class="badge bg-primary">

                                            <?= escapeHtml($user["role"]) ?>

                                        </span>

                                    </div>

                                </td>

                                <td data-label="Status">

                                    <div>

                                        <span class="badge <?=
                                            $isActive
                                                ? "bg-success"
                                                : "bg-danger"
                                        ?>">

                                            <?= $isActive
                                                ? "Active"
                                                : "Inactive" ?>

                                        </span>

                                    </div>

                                </td>

                                <td class="actions-cell"
                                    data-label="Actions">

                                    <div>

                                        <?php if ($isProtected): ?>

                                            <span class="user-protected">

                                                <i class="bi bi-shield-lock me-1"></i>

                                                Protected

                                            </span>

                                        <?php else: ?>

                                            <div class="user-actions">

                                                <button type="button"
                                                        class="btn btn-outline-primary btn-sm"
                                                        data-bs-toggle="modal"
                                                        data-bs-target="#editUser<?= $id ?>">

                                                    <i class="bi bi-pencil me-1"></i>

                                                    Edit

                                                </button>

                                                <button type="button"
                                                        class="btn btn-outline-secondary btn-sm"
                                                        data-bs-toggle="modal"
                                                        data-bs-target="#resetPassword<?= $id ?>">

                                                    <i class="bi bi-key me-1"></i>

                                                    Password

                                                </button>

                                                <?php if (!$isSelf): ?>

                                                    <button type="button"
                                                            class="btn btn-sm <?=
                                                                $isActive
                                                                    ? "btn-outline-danger"
                                                                    : "btn-outline-success"
                                                            ?>"
                                                            data-bs-toggle="modal"
                                                            data-bs-target="#statusUser<?= $id ?>">

                                                        <?= $isActive
                                                            ? "Deactivate"
                                                            : "Activate" ?>

                                                    </button>

                                                <?php endif; ?>

                                            </div>

                                        <?php endif; ?>

                                    </div>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

                <!-- EMPTY STATE -->

                <div id="noResults"
                     class="empty-state text-center p-4"
                     hidden>

                    <div class="empty-state-icon mx-auto mb-2">

                        <i class="bi bi-people"></i>

                    </div>

                    <div class="fw-semibold mb-1">
                        No matching users found
                    </div>

                    <p class="small text-muted mb-0">
                        Try adjusting your search or clearing the filters.
                    </p>

                </div>

            </section>

            <!-- ACCOUNT INFORMATION -->

            <div class="users-information">

                <i class="bi bi-info-circle"
                   aria-hidden="true"></i>

                <div>

                    <div class="fw-semibold mb-1">
                        Account Access and Security
                    </div>

                    Deactivated accounts cannot log in.
                    Historical requests and equipment assignments
                    are preserved. Administrator accounts are
                    protected against unauthorized modifications.

                </div>

            </div>

        </main>

        <?php require __DIR__ . "/includes/footer.php"; ?>

    </div>

</div>

<!-- =====================================================
     CREATE USER MODAL
====================================================== -->

<div class="modal fade user-management-modal"
     id="createUserModal"
     tabindex="-1"
     aria-labelledby="createUserTitle"
     aria-hidden="true">

    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">

        <div class="modal-content">

            <form method="POST">

                <input type="hidden"
                       name="csrf_token"
                       value="<?= escapeHtml(csrfToken()) ?>">

                <input type="hidden"
                       name="action"
                       value="create">

                <div class="modal-header">

                    <div>

                        <h5 class="modal-title"
                            id="createUserTitle">

                            Create User Account

                        </h5>

                        <p class="small text-muted mb-0 mt-1">
                            Register a new AssetFlow user.
                        </p>

                    </div>

                    <button type="button"
                            class="btn-close"
                            data-bs-dismiss="modal"
                            aria-label="Close">
                    </button>

                </div>

                <div class="modal-body">

                    <div class="mb-3">

                        <label for="createName"
                               class="form-label">

                            Full Name

                        </label>

                        <input type="text"
                               id="createName"
                               name="name"
                               class="form-control"
                               placeholder="Enter full name"
                               maxlength="100"
                               required>

                    </div>

                    <div class="mb-3">

                        <label for="createEmail"
                               class="form-label">

                            Email Address

                        </label>

                        <input type="email"
                               id="createEmail"
                               name="email"
                               class="form-control"
                               placeholder="name@example.com"
                               maxlength="100"
                               required>

                    </div>

                    <div class="mb-3">

                        <label for="createRole"
                               class="form-label">

                            User Role

                        </label>

                        <select id="createRole"
                                name="role"
                                class="form-select"
                                required>

                            <?php foreach ($validRoles as $role): ?>

                                <option value="<?= escapeHtml($role) ?>">

                                    <?= escapeHtml($role) ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                        <div class="form-text">
                            Determines the user's system permissions.
                        </div>

                    </div>

                    <div class="mb-3">

                        <label for="createPassword"
                               class="form-label">

                            Initial Password

                        </label>

                        <input type="password"
                               id="createPassword"
                               name="password"
                               class="form-control"
                               autocomplete="new-password"
                               minlength="12"
                               maxlength="72"
                               required>

                        <div class="form-text">

                            Use at least 12 characters, up to 72 bytes.
                            A strong, unique passphrase is recommended.

                        </div>

                    </div>

                    <div class="alert alert-info small mb-0">

                        <i class="bi bi-info-circle me-1"></i>

                        New accounts are active immediately.

                    </div>

                </div>

                <div class="modal-footer">

                    <button type="button"
                            class="btn btn-outline-secondary"
                            data-bs-dismiss="modal">

                        Cancel

                    </button>

                    <button type="submit"
                            class="btn btn-primary">

                        <i class="bi bi-person-plus me-1"></i>

                        Create Account

                    </button>

                </div>

            </form>

        </div>

    </div>

</div>

<!-- =====================================================
     INDIVIDUAL USER MANAGEMENT MODALS
====================================================== -->

<?php foreach ($users as $user): ?>

    <?php

    $id = (int) $user["user_id"];

    $isSelf = $id === $adminId;

    $isActive = (int) $user["is_active"] === 1;

    if (
        $user["role"] === "Administrator" &&
        !$isSelf
    ) {
        continue;
    }

    ?>

    <!-- EDIT USER MODAL -->

    <div class="modal fade user-management-modal"
         id="editUser<?= $id ?>"
         tabindex="-1"
         aria-labelledby="editTitle<?= $id ?>"
         aria-hidden="true">

        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">

            <div class="modal-content">

                <form method="POST">

                    <input type="hidden"
                           name="csrf_token"
                           value="<?= escapeHtml(csrfToken()) ?>">

                    <input type="hidden"
                           name="action"
                           value="update">

                    <input type="hidden"
                           name="user_id"
                           value="<?= $id ?>">

                    <div class="modal-header">

                        <h5 class="modal-title"
                            id="editTitle<?= $id ?>">

                            Edit User Account

                        </h5>

                        <button type="button"
                                class="btn-close"
                                data-bs-dismiss="modal"
                                aria-label="Close">
                        </button>

                    </div>

                    <div class="modal-body">

                        <div class="modal-account-summary">

                            <div class="user-initials">

                                <?= escapeHtml(
                                    userInitials($user["name"])
                                ) ?>

                            </div>

                            <div>

                                <div class="fw-semibold">

                                    <?= escapeHtml($user["name"]) ?>

                                </div>

                                <div class="small text-muted">

                                    User #<?= $id ?>

                                </div>

                            </div>

                        </div>

                        <div class="mb-3">

                            <label for="editName<?= $id ?>"
                                   class="form-label">

                                Full Name

                            </label>

                            <input type="text"
                                   id="editName<?= $id ?>"
                                   name="name"
                                   class="form-control"
                                   maxlength="100"
                                   value="<?= escapeHtml($user["name"]) ?>"
                                   required>

                        </div>

                        <div class="mb-3">

                            <label for="editEmail<?= $id ?>"
                                   class="form-label">

                                Email Address

                            </label>

                            <input type="email"
                                   id="editEmail<?= $id ?>"
                                   name="email"
                                   class="form-control"
                                   maxlength="100"
                                   value="<?= escapeHtml($user["email"]) ?>"
                                   required>

                        </div>

                        <div class="mb-3">

                            <label for="editRole<?= $id ?>"
                                   class="form-label">

                                User Role

                            </label>

                            <?php if ($isSelf): ?>

                                <input type="hidden"
                                       name="role"
                                       value="Administrator">

                                <input type="text"
                                       id="editRole<?= $id ?>"
                                       class="form-control"
                                       value="Administrator"
                                       readonly>

                                <div class="form-text">

                                    <i class="bi bi-shield-lock me-1"></i>

                                    Your administrator role is protected.

                                </div>

                            <?php else: ?>

                                <select id="editRole<?= $id ?>"
                                        name="role"
                                        class="form-select"
                                        required>

                                    <?php foreach ($validRoles as $role): ?>

                                        <option value="<?= escapeHtml($role) ?>"
                                            <?= $user["role"] === $role
                                                ? "selected"
                                                : "" ?>>

                                            <?= escapeHtml($role) ?>

                                        </option>

                                    <?php endforeach; ?>

                                </select>

                                <div class="form-text">

                                    Changing a user's role changes
                                    their system permissions.

                                </div>

                            <?php endif; ?>

                        </div>

                    </div>

                    <div class="modal-footer">

                        <button type="button"
                                class="btn btn-outline-secondary"
                                data-bs-dismiss="modal">

                            Cancel

                        </button>

                        <button type="submit"
                                class="btn btn-primary">

                            <i class="bi bi-check-lg me-1"></i>

                            Save Changes

                        </button>

                    </div>

                </form>

            </div>

        </div>

    </div>

    <!-- PASSWORD RESET MODAL -->

    <div class="modal fade user-management-modal"
         id="resetPassword<?= $id ?>"
         tabindex="-1"
         aria-labelledby="passwordTitle<?= $id ?>"
         aria-hidden="true">

        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">

            <div class="modal-content">

                <form method="POST">

                    <input type="hidden"
                           name="csrf_token"
                           value="<?= escapeHtml(csrfToken()) ?>">

                    <input type="hidden"
                           name="action"
                           value="reset_password">

                    <input type="hidden"
                           name="user_id"
                           value="<?= $id ?>">

                    <div class="modal-header">

                        <h5 class="modal-title"
                            id="passwordTitle<?= $id ?>">

                            <?= $isSelf
                                ? "Change Password"
                                : "Reset Password" ?>

                        </h5>

                        <button type="button"
                                class="btn-close"
                                data-bs-dismiss="modal"
                                aria-label="Close">
                        </button>

                    </div>

                    <div class="modal-body">

                        <div class="modal-account-summary">

                            <div class="user-initials">

                                <?= escapeHtml(
                                    userInitials($user["name"])
                                ) ?>

                            </div>

                            <div>

                                <div class="fw-semibold">

                                    <?= escapeHtml($user["name"]) ?>

                                </div>

                                <div class="small text-muted">

                                    <?= escapeHtml($user["email"]) ?>

                                </div>

                            </div>

                        </div>

                        <?php if ($isSelf): ?>

                            <div class="mb-3">

                                <label for="currentPassword<?= $id ?>"
                                       class="form-label">

                                    Current Password

                                </label>

                                <input type="password"
                                       id="currentPassword<?= $id ?>"
                                       name="current_password"
                                       class="form-control"
                                       autocomplete="current-password"
                                       required>

                            </div>

                        <?php endif; ?>

                        <div class="mb-3">

                            <label for="newPassword<?= $id ?>"
                                   class="form-label">

                                New Password

                            </label>

                            <input type="password"
                                   id="newPassword<?= $id ?>"
                                   name="password"
                                   class="form-control"
                                   autocomplete="new-password"
                                   minlength="12"
                                   maxlength="72"
                                   required>

                            <div class="form-text">

                                Use at least 12 characters, up to 72 bytes.
                                A strong, unique passphrase is recommended.
                            </div>

                        </div>

                        <div class="alert alert-warning small mb-0">

                            <i class="bi bi-exclamation-triangle me-1"></i>

                            The existing password will be replaced.
                            Future logins will require the new password.

                        </div>

                    </div>

                    <div class="modal-footer">

                        <button type="button"
                                class="btn btn-outline-secondary"
                                data-bs-dismiss="modal">

                            Cancel

                        </button>

                        <button type="submit"
                                class="btn btn-primary">

                            <i class="bi bi-key me-1"></i>

                            Save Password

                        </button>

                    </div>

                </form>

            </div>

        </div>

    </div>

    <!-- ACTIVATE / DEACTIVATE MODAL -->

    <?php if (!$isSelf): ?>

        <div class="modal fade user-management-modal"
             id="statusUser<?= $id ?>"
             tabindex="-1"
             aria-labelledby="statusTitle<?= $id ?>"
             aria-hidden="true">

            <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">

                <div class="modal-content">

                    <form method="POST">

                        <input type="hidden"
                               name="csrf_token"
                               value="<?= escapeHtml(csrfToken()) ?>">

                        <input type="hidden"
                               name="action"
                               value="toggle_status">

                        <input type="hidden"
                               name="user_id"
                               value="<?= $id ?>">

                        <div class="modal-header">

                            <h5 class="modal-title"
                                id="statusTitle<?= $id ?>">

                                <?= $isActive
                                    ? "Deactivate Account"
                                    : "Activate Account" ?>

                            </h5>

                            <button type="button"
                                    class="btn-close"
                                    data-bs-dismiss="modal"
                                    aria-label="Close">
                            </button>

                        </div>

                        <div class="modal-body">

                            <div class="modal-account-summary">

                                <div class="user-initials">

                                    <?= escapeHtml(
                                        userInitials($user["name"])
                                    ) ?>

                                </div>

                                <div>

                                    <div class="fw-semibold">

                                        <?= escapeHtml($user["name"]) ?>

                                    </div>

                                    <div class="small text-muted">

                                        <?= escapeHtml($user["email"]) ?>

                                    </div>

                                </div>

                            </div>

                            <p>

                                Are you sure you want to

                                <?= $isActive
                                    ? "deactivate"
                                    : "activate" ?>

                                this account?

                            </p>

                            <div class="alert <?=
                                $isActive
                                    ? "alert-warning"
                                    : "alert-info"
                            ?> small mb-0">

                                <?php if ($isActive): ?>

                                    The user will be unable to log in.
                                    Existing requests and equipment
                                    records will be preserved.

                                <?php else: ?>

                                    The user will regain access
                                    according to their assigned role.

                                <?php endif; ?>

                            </div>

                        </div>

                        <div class="modal-footer">

                            <button type="button"
                                    class="btn btn-outline-secondary"
                                    data-bs-dismiss="modal">

                                Cancel

                            </button>

                            <button type="submit"
                                    class="btn <?=
                                        $isActive
                                            ? "btn-danger"
                                            : "btn-success"
                                    ?>">

                                <?= $isActive
                                    ? "Deactivate Account"
                                    : "Activate Account" ?>

                            </button>

                        </div>

                    </form>

                </div>

            </div>

        </div>

    <?php endif; ?>

<?php endforeach; ?>

<!-- =====================================================
     SEARCH AND FILTER FUNCTIONALITY
====================================================== -->

<script>

document.addEventListener("DOMContentLoaded", function () {

    const searchInput =
        document.getElementById("userSearch");

    const roleFilter =
        document.getElementById("roleFilter");

    const statusFilter =
        document.getElementById("statusFilter");

    const clearButton =
        document.getElementById("clearUserFilters");

    const userRows =
        document.querySelectorAll(".user-row");

    const noResults =
        document.getElementById("noResults");

    const userCount =
        document.getElementById("userCount");

    const tableWrapper =
        document.getElementById("userTableWrapper");

    function filterUsers() {

        const search =
            searchInput.value.toLowerCase().trim();

        const role = roleFilter.value;

        const status = statusFilter.value;

        let visibleCount = 0;

        userRows.forEach(function (row) {

            const name =
                row.dataset.name.toLowerCase();

            const email =
                row.dataset.email.toLowerCase();

            const id =
                "#" + row.dataset.id;

            const matchesSearch =
                name.includes(search) ||
                email.includes(search) ||
                id.includes(search);

            const matchesRole =
                role === "" ||
                row.dataset.role === role;

            const matchesStatus =
                status === "" ||
                row.dataset.status === status;

            const visible =
                matchesSearch &&
                matchesRole &&
                matchesStatus;

            row.hidden = !visible;

            if (visible) {
                visibleCount++;
            }

        });

        noResults.hidden = visibleCount !== 0;

        tableWrapper.hidden = visibleCount === 0;

        userCount.textContent =
            visibleCount +
            " of " +
            userRows.length +
            " users";

    }

    searchInput.addEventListener(
        "input",
        filterUsers
    );

    roleFilter.addEventListener(
        "change",
        filterUsers
    );

    statusFilter.addEventListener(
        "change",
        filterUsers
    );

    clearButton.addEventListener("click", function () {

        searchInput.value = "";

        roleFilter.value = "";

        statusFilter.value = "";

        filterUsers();

    });

    filterUsers();

});

</script>

</body>

</html>