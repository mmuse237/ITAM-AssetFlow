<?php

require_once __DIR__ . "/config/auth.php";

$admin = requireRole("Administrator");

$name = $admin["name"];
$pageTitle = "Dashboard";
$activePage = "admin_dashboard.php";

/* =========================================================
   DATABASE STATISTICS
========================================================= */

$userStats = $conn->query("
    SELECT
        COUNT(*) AS total_users,
        COALESCE(SUM(is_active = 1), 0) AS active_users,
        COALESCE(SUM(is_active = 0), 0) AS inactive_users,
        COALESCE(SUM(role = 'Employee'), 0) AS employees,
        COALESCE(SUM(role = 'Manager'), 0) AS managers,
        COALESCE(SUM(role = 'IT Staff'), 0) AS it_staff,
        COALESCE(SUM(role = 'Administrator'), 0) AS administrators
    FROM users
")->fetch_assoc();

$assetStats = $conn->query("
    SELECT
        COUNT(*) AS total_assets,
        COALESCE(SUM(status = 'Available'), 0) AS available_assets,
        COALESCE(SUM(status = 'Assigned'), 0) AS assigned_assets,
        COALESCE(SUM(status = 'Retired'), 0) AS retired_assets,
        COALESCE(SUM(status = 'Maintenance'), 0) AS maintenance_assets
    FROM assets
")->fetch_assoc();

$requestStats = $conn->query("
    SELECT
        COUNT(*) AS total_requests,
        COALESCE(SUM(status = 'Pending'), 0) AS pending_requests,
        COALESCE(SUM(status = 'Approved'), 0) AS approved_requests,
        COALESCE(SUM(status = 'Rejected'), 0) AS rejected_requests
    FROM asset_requests
")->fetch_assoc();

$assignmentStats = $conn->query("
    SELECT
        COUNT(*) AS total_assignments,
        COALESCE(SUM(assignment_status = 'Active'), 0)
            AS active_assignments,
        COALESCE(SUM(assignment_status = 'Returned'), 0)
            AS returned_assignments
    FROM asset_assignments
")->fetch_assoc();

/* =========================================================
   DATABASE RECORDS
========================================================= */

$users = $conn->query("
    SELECT
        user_id,
        name,
        email,
        role,
        is_active,
        created_at
    FROM users
    ORDER BY user_id ASC
")->fetch_all(MYSQLI_ASSOC);

$assets = $conn->query("
    SELECT
        a.asset_id,
        a.asset_tag,
        a.asset_type,
        a.status,
        a.retired_date,
        a.retirement_reason,
        u.name AS retired_by_name
    FROM assets a
    LEFT JOIN users u
        ON a.retired_by = u.user_id
    ORDER BY a.asset_id ASC
")->fetch_all(MYSQLI_ASSOC);

$requests = $conn->query("
    SELECT
        ar.request_id,
        ar.equipment_type,
        ar.priority,
        ar.status,
        ar.request_date,
        u.name AS employee_name
    FROM asset_requests ar
    JOIN users u
        ON ar.user_id = u.user_id
    ORDER BY ar.request_id DESC
    LIMIT 10
")->fetch_all(MYSQLI_ASSOC);

$assignments = $conn->query("
    SELECT
        aa.assignment_id,
        aa.assigned_date,
        aa.returned_date,
        aa.assignment_status,
        a.asset_tag,
        a.asset_type,
        u.name AS employee_name
    FROM asset_assignments aa
    JOIN assets a
        ON aa.asset_id = a.asset_id
    JOIN users u
        ON aa.user_id = u.user_id
    ORDER BY aa.assignment_id DESC
    LIMIT 10
")->fetch_all(MYSQLI_ASSOC);

$retiredAssets = array_filter(
    $assets,
    function ($asset) {
        return $asset["status"] === "Retired";
    }
);

usort($retiredAssets, function ($a, $b) {

    return strcmp(
        $b["retired_date"] ?? "",
        $a["retired_date"] ?? ""
    );

});

/* =========================================================
   DISPLAY HELPERS
========================================================= */

function adminStatusClass($status) {

    $classes = [
        "Available" => "bg-success",
        "Approved" => "bg-success",
        "Active" => "bg-success",
        "Assigned" => "bg-primary",
        "Pending" => "bg-warning text-dark",
        "Maintenance" => "bg-warning text-dark",
        "Rejected" => "bg-danger",
        "Inactive" => "bg-danger",
        "Retired" => "bg-dark",
        "Returned" => "bg-secondary",
        "High" => "bg-danger",
        "Normal" => "bg-primary",
        "Low" => "bg-secondary"
    ];

    return $classes[$status] ?? "bg-secondary";
}

function adminBadge($status) {

    return '<span class="badge ' .
        escapeHtml(adminStatusClass($status)) .
        '">' .
        escapeHtml($status) .
        '</span>';
}

function adminRoleBadge($role) {

    return '<span class="badge bg-primary">' .
        escapeHtml($role) .
        '</span>';
}

function adminDate($value) {

    if (empty($value)) {
        return "—";
    }

    $timestamp = strtotime($value);

    return $timestamp !== false
        ? date("M j, Y", $timestamp)
        : $value;
}

function adminEquipment($type) {

    $icons = [
        "laptop" => "laptop",
        "desktop" => "pc-display",
        "desktop computer" => "pc-display",
        "monitor" => "display",
        "keyboard" => "keyboard",
        "mouse" => "mouse",
        "headset" => "headset"
    ];

    $icon = $icons[strtolower(trim($type))]
        ?? "box-seam";

    return '<span class="admin-equipment-label">' .
        '<i class="bi bi-' .
        escapeHtml($icon) .
        ' text-muted" aria-hidden="true"></i>' .
        '<span>' .
        escapeHtml($type) .
        '</span></span>';
}

/* =========================================================
   WORKSPACE OVERVIEW
========================================================= */

$statistics = [

    [
        "label" => "Registered Users",
        "value" => $userStats["total_users"],
        "icon" => "people",
        "color" => "primary",
        "description" => "All registered accounts"
    ],

    [
        "label" => "Active Accounts",
        "value" => $userStats["active_users"],
        "icon" => "person-check",
        "color" => "success",
        "description" => "Accounts with system access"
    ],

    [
        "label" => "Total Equipment",
        "value" => $assetStats["total_assets"],
        "icon" => "pc-display",
        "color" => "primary",
        "description" => "All registered equipment"
    ],

    [
        "label" => "Available Equipment",
        "value" => $assetStats["available_assets"],
        "icon" => "check-circle",
        "color" => "success",
        "description" => "Ready for assignment"
    ],

    [
        "label" => "Total Requests",
        "value" => $requestStats["total_requests"],
        "icon" => "clipboard-data",
        "color" => "primary",
        "description" => "All employee requests"
    ],

    [
        "label" => "Pending Requests",
        "value" => $requestStats["pending_requests"],
        "icon" => "clock-history",
        "color" => "warning",
        "description" => "Awaiting manager review"
    ],

    [
        "label" => "Active Assignments",
        "value" => $assignmentStats["active_assignments"],
        "icon" => "person-workspace",
        "color" => "teal",
        "description" => "Currently assigned equipment"
    ],

    [
        "label" => "Retired Equipment",
        "value" => $assetStats["retired_assets"],
        "icon" => "archive",
        "color" => "danger",
        "description" => "Removed from service"
    ]

];

/* =========================================================
   SYSTEM BREAKDOWN
========================================================= */

$overviews = [

    [
        "title" => "User Role Distribution",
        "description" => "Registered accounts by role",
        "icon" => "people",
        "total" => $userStats["total_users"],
        "items" => [
            [
                "label" => "Employees",
                "value" => $userStats["employees"],
                "color" => "primary"
            ],
            [
                "label" => "Managers",
                "value" => $userStats["managers"],
                "color" => "teal"
            ],
            [
                "label" => "IT Staff",
                "value" => $userStats["it_staff"],
                "color" => "warning"
            ],
            [
                "label" => "Administrators",
                "value" => $userStats["administrators"],
                "color" => "secondary"
            ]
        ]
    ],

    [
        "title" => "Equipment Overview",
        "description" => "Current inventory distribution",
        "icon" => "boxes",
        "total" => $assetStats["total_assets"],
        "items" => [
            [
                "label" => "Available",
                "value" => $assetStats["available_assets"],
                "color" => "success"
            ],
            [
                "label" => "Assigned",
                "value" => $assetStats["assigned_assets"],
                "color" => "primary"
            ],
            [
                "label" => "Maintenance",
                "value" => $assetStats["maintenance_assets"],
                "color" => "warning"
            ],
            [
                "label" => "Retired",
                "value" => $assetStats["retired_assets"],
                "color" => "secondary"
            ]
        ]
    ],

    [
        "title" => "Request Overview",
        "description" => "Employee request decisions",
        "icon" => "clipboard-check",
        "total" => $requestStats["total_requests"],
        "items" => [
            [
                "label" => "Pending",
                "value" => $requestStats["pending_requests"],
                "color" => "warning"
            ],
            [
                "label" => "Approved",
                "value" => $requestStats["approved_requests"],
                "color" => "success"
            ],
            [
                "label" => "Rejected",
                "value" => $requestStats["rejected_requests"],
                "color" => "danger"
            ],
            [
                "label" => "Total Requests",
                "value" => $requestStats["total_requests"],
                "color" => "primary"
            ]
        ]
    ]

];

/* =========================================================
   REUSABLE TABLE COMPONENTS
========================================================= */

function adminSectionStart(
    $id,
    $title,
    $description,
    $count,
    $columns,
    $statuses = [],
    $managementLink = null,
    $managementLabel = null
) {
?>

    <section
        id="<?= escapeHtml($id) ?>"
        class="card admin-section mb-4"
        data-admin-section>

        <div class="card-header admin-section-header">

            <div class="admin-section-heading">

                <h2 class="section-title mb-1">
                    <?= escapeHtml($title) ?>
                </h2>

                <p class="small text-muted mb-0">
                    <?= escapeHtml($description) ?>
                </p>

            </div>

            <div class="admin-section-actions">

                <span
                    class="small text-muted"
                    data-record-count
                    aria-live="polite">

                    <?= (int) $count ?> records

                </span>

                <?php if ($managementLink): ?>

                    <a href="<?= escapeHtml($managementLink) ?>"
                       class="btn btn-primary btn-sm">

                        <?= escapeHtml($managementLabel) ?>

                        <i class="bi bi-arrow-right ms-1"
                           aria-hidden="true"></i>

                    </a>

                <?php endif; ?>

            </div>

        </div>

        <div class="card-body admin-filter-body">

            <div class="admin-filter-toolbar">

                <div class="admin-search-field">

                    <label
                        class="form-label small"
                        for="<?= escapeHtml($id) ?>Search">

                        Search Records

                    </label>

                    <div class="search-input-wrapper">

                        <i class="bi bi-search"
                           aria-hidden="true"></i>

                        <input
                            type="search"
                            id="<?= escapeHtml($id) ?>Search"
                            class="form-control"
                            placeholder="Search records..."
                            data-admin-search>

                    </div>

                </div>

                <?php if (!empty($statuses)): ?>

                    <div class="admin-filter-field">

                        <label
                            class="form-label small"
                            for="<?= escapeHtml($id) ?>Status">

                            Status

                        </label>

                        <select
                            id="<?= escapeHtml($id) ?>Status"
                            class="form-select"
                            data-admin-status>

                            <option value="">
                                All Statuses
                            </option>

                            <?php foreach ($statuses as $status): ?>

                                <option value="<?= escapeHtml($status) ?>">

                                    <?= escapeHtml($status) ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                <?php endif; ?>

                <button
                    type="button"
                    class="btn btn-outline-secondary admin-clear-button"
                    data-admin-clear>

                    <i class="bi bi-arrow-counterclockwise me-1"
                       aria-hidden="true"></i>

                    Clear Filters

                </button>

            </div>

        </div>

        <div class="table-responsive">

            <table class="table table-hover align-middle
                          admin-data-table mb-0">

                <thead>

                    <tr>

                        <?php foreach ($columns as $column): ?>

                            <th scope="col">
                                <?= escapeHtml($column) ?>
                            </th>

                        <?php endforeach; ?>

                    </tr>

                </thead>

                <tbody>

<?php
}

function adminSectionEnd($emptyMessage) {
?>

                </tbody>

            </table>

        </div>

        <div class="empty-state text-center p-4"
             data-admin-empty hidden>

            <div class="empty-state-icon mx-auto mb-2">

                <i class="bi bi-inbox"
                   aria-hidden="true"></i>

            </div>

            <div class="fw-semibold mb-1">
                No records found
            </div>

            <p class="small text-muted mb-0">
                <?= escapeHtml($emptyMessage) ?>
            </p>

        </div>

    </section>

<?php
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Administrator Dashboard | AssetFlow</title>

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

        /* ================================================
           DASHBOARD FOUNDATION
        ================================================ */

        .admin-dashboard {
            width: 100%;
            max-width: 100%;
            min-width: 0;
        }

        .admin-dashboard .page-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }

        /* ================================================
           WORKSPACE OVERVIEW
        ================================================ */

        .admin-stats-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 16px;
            margin-bottom: 24px;
            width: 100%;
            min-width: 0;
        }

        .admin-overview-card {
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

        .admin-overview-content {
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            gap: 10px;
            min-width: 0;
        }

        .admin-overview-label {
            color: #64748b;
            font-size: 0.85rem;
            font-weight: 500;
            line-height: 1.4;
            margin: 0;
            overflow-wrap: anywhere;
        }

        .admin-overview-value {
            color: #0f172a;
            font-size: 2rem;
            font-weight: 700;
            line-height: 1;
            margin: 0;
            font-variant-numeric: tabular-nums;
        }

        .admin-overview-description {
            grid-column: 1 / -1;
            color: #64748b;
            font-size: 0.75rem;
            line-height: 1.4;
            margin: 0;
            overflow-wrap: anywhere;
        }

        .admin-overview-icon {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 42px;
            height: 42px;
            border-radius: 11px;
            font-size: 1.15rem;
        }

        .admin-icon-primary {
            background: #eff6ff;
            color: #2563eb;
        }

        .admin-icon-success {
            background: #dcfce7;
            color: #15803d;
        }

        .admin-icon-warning {
            background: #fef3c7;
            color: #b45309;
        }

        .admin-icon-teal {
            background: #ccfbf1;
            color: #0f766e;
        }

        .admin-icon-secondary {
            background: #f1f5f9;
            color: #64748b;
        }

        .admin-icon-danger {
            background: #fee2e2;
            color: #b91c1c;
        }

        /* ================================================
           SYSTEM BREAKDOWN
        ================================================ */

        .admin-breakdown-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 16px;
            margin-bottom: 24px;
        }

        .admin-breakdown-card {
            min-width: 0;
            padding: 20px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
        }

        .admin-breakdown-heading {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 22px;
        }

        .admin-breakdown-heading > div:first-child {
            min-width: 0;
        }

        .admin-breakdown-title {
            font-size: 0.95rem;
            font-weight: 650;
            color: #0f172a;
            margin-bottom: 4px;
        }

        .admin-breakdown-description {
            font-size: 0.75rem;
            color: #64748b;
            margin: 0;
        }

        .admin-breakdown-icon {
            display: flex;
            align-items: center;
            justify-content: center;
            flex: 0 0 34px;
            width: 34px;
            height: 34px;
            border-radius: 9px;
            background: #eff6ff;
            color: #2563eb;
        }

        .admin-breakdown-item {
            margin-bottom: 16px;
        }

        .admin-breakdown-item:last-child {
            margin-bottom: 0;
        }

        .admin-breakdown-label {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 7px;
            font-size: 0.8rem;
            color: #475569;
        }

        .admin-breakdown-label strong {
            color: #0f172a;
            font-weight: 650;
            font-variant-numeric: tabular-nums;
        }

        .admin-progress-track {
            height: 6px;
            background: #f1f5f9;
            border-radius: 20px;
            overflow: hidden;
        }

        .admin-progress-fill {
            height: 100%;
            border-radius: 20px;
        }

        .admin-progress-primary {
            background: #2563eb;
        }

        .admin-progress-success {
            background: #22c55e;
        }

        .admin-progress-warning {
            background: #f59e0b;
        }

        .admin-progress-teal {
            background: #14b8a6;
        }

        .admin-progress-secondary {
            background: #94a3b8;
        }

        .admin-progress-danger {
            background: #ef4444;
        }

        /* ================================================
           TABLES AND FILTERS
        ================================================ */

        .admin-section {
            min-width: 0;
            width: 100%;
            max-width: 100%;
        }

        .admin-section-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
        }

        .admin-section-heading {
            min-width: 0;
        }

        .admin-section-actions {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
        }

        .admin-filter-body {
            padding: 16px 20px;
        }

        .admin-filter-toolbar {
            display: flex;
            align-items: flex-end;
            flex-wrap: wrap;
            gap: 12px;
        }

        .admin-search-field {
            flex: 2 1 220px;
            min-width: 0;
        }

        .admin-filter-field {
            flex: 1 1 160px;
            min-width: 0;
        }

        .admin-clear-button {
            min-height: 42px;
        }

        .admin-data-table {
            width: 100%;
        }

        .admin-data-table td {
            vertical-align: middle;
            overflow-wrap: anywhere;
        }

        .admin-equipment-label {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            min-width: 0;
        }

        .admin-equipment-label span {
            overflow-wrap: anywhere;
        }

        .admin-user-email {
            white-space: normal;
            overflow-wrap: anywhere;
        }

        .admin-retirement-reason {
            max-width: 280px;
            white-space: normal;
            overflow-wrap: anywhere;
        }

        .admin-section [hidden] {
            display: none !important;
        }

        /* ================================================
           TABLET AND SMALLER DESKTOP
        ================================================ */

        @media (max-width: 1199.98px) {

            .admin-stats-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 14px;
            }

            .admin-overview-card {
                min-height: 118px;
                padding: 16px;
            }

            .admin-breakdown-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

        }

        /* ================================================
           MOBILE RESPONSIVENESS
        ================================================ */

        @media (max-width: 767.98px) {

            .admin-dashboard,
            .admin-section,
            .admin-section .table-responsive {
                width: 100%;
                max-width: 100%;
                min-width: 0;
            }

            .admin-dashboard .page-actions {
                width: 100%;
            }

            .admin-dashboard .page-actions .btn {
                flex: 1 1 100%;
                width: 100%;
            }

            .admin-stats-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 10px;
                margin-bottom: 20px;
            }

            .admin-overview-card {
                grid-template-columns: minmax(0, 1fr) 30px;
                column-gap: 6px;
                row-gap: 8px;
                min-height: 116px;
                padding: 12px;
                border-radius: 12px;
            }

            .admin-overview-content {
                gap: 8px;
            }

            .admin-overview-label {
                font-size: 0.75rem;
            }

            .admin-overview-value {
                font-size: 1.65rem;
            }

            .admin-overview-description {
                font-size: 0.7rem;
            }

            .admin-overview-icon {
                width: 30px;
                height: 30px;
                border-radius: 8px;
                font-size: 0.9rem;
            }

            .admin-breakdown-grid {
                grid-template-columns: minmax(0, 1fr);
                gap: 12px;
            }

            .admin-breakdown-card {
                padding: 16px;
            }

            .admin-section-actions {
                width: 100%;
                justify-content: space-between;
            }

            .admin-filter-body {
                padding: 16px;
            }

            .admin-filter-toolbar {
                flex-direction: column;
                align-items: stretch;
            }

            .admin-search-field,
            .admin-filter-field {
                flex: 0 0 auto;
                width: 100%;
            }

            .admin-clear-button {
                width: 100%;
            }

            /* Convert tables into mobile record cards */

            .admin-section .table-responsive {
                position: relative;
                overflow: visible;
                padding: 12px;
            }

            .admin-data-table,
            .admin-data-table tbody {
                display: block;
                width: 100%;
                min-width: 0;
                max-width: 100%;
            }

            .admin-data-table > thead {
                position: absolute;
                top: 0;
                left: 0;
                width: 1px;
                height: 1px;
                max-width: 1px;
                overflow: hidden;
                clip-path: inset(50%);
            }

            .admin-data-table > thead > tr,
            .admin-data-table > thead > tr > th {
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

            .admin-data-table > tbody > tr {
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

            .admin-data-table > tbody > tr:last-child {
                margin-bottom: 0;
            }

            .admin-data-table > tbody > tr > td {
                display: grid;
                grid-template-columns:
                    minmax(0, 0.85fr) minmax(0, 1.15fr);
                align-items: center;
                gap: 10px;
                width: 100%;
                max-width: 100%;
                min-width: 0;
                padding: 11px 0;
                border-bottom: 1px solid #e2e8f0;
                text-align: right;
                white-space: normal;
                background: transparent;
                box-shadow: none;
            }

            .admin-data-table > tbody > tr > td::before {
                content: attr(data-label);
                color: #64748b;
                font-size: 0.75rem;
                font-weight: 600;
                text-align: left;
            }

            .admin-data-table > tbody > tr > td > div {
                min-width: 0;
                max-width: 100%;
                overflow-wrap: anywhere;
            }

            .admin-data-table > tbody > tr > td:last-child {
                border-bottom: 0;
            }

            .admin-equipment-label {
                justify-content: flex-end;
            }

            .admin-retirement-reason {
                max-width: 100%;
            }

            .admin-dashboard .badge {
                white-space: normal;
                overflow-wrap: anywhere;
            }

        }

        @media (max-width: 359.98px) {

            .admin-stats-grid {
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

        <main class="app-content admin-dashboard"
              id="mainContent">

            <!-- PAGE HEADING -->

            <div class="page-heading">

                <div class="page-heading-content">

                    <div class="small text-muted mb-2">
                        Administration Workspace
                    </div>

                    <h1 class="page-title">
                        Administrator Dashboard
                    </h1>

                    <p class="page-description">

                        Welcome back, <?= escapeHtml($name) ?>.
                        Monitor system users, equipment inventory,
                        requests and asset lifecycle activity.

                    </p>

                </div>

                <div class="page-actions">

                    <a href="admin_users.php"
                       class="btn btn-outline-primary">

                        <i class="bi bi-people me-1"
                           aria-hidden="true"></i>

                        Manage Users

                    </a>

                    <a href="admin_assets.php"
                       class="btn btn-primary">

                        <i class="bi bi-pc-display me-1"
                           aria-hidden="true"></i>

                        Manage Equipment

                    </a>

                </div>

            </div>

            <!-- WORKSPACE OVERVIEW -->

            <div class="d-flex align-items-center
                        justify-content-between flex-wrap
                        gap-2 mb-3">

                <h2 class="section-title mb-0">
                    Workspace Overview
                </h2>

                <span class="small text-muted">

                    <i class="bi bi-calendar3 me-1"
                       aria-hidden="true"></i>

                    <?= escapeHtml(date("M j, Y")) ?>

                </span>

            </div>

            <div class="admin-stats-grid">

                <?php foreach ($statistics as $stat): ?>

                    <div class="admin-overview-card">

                        <div class="admin-overview-content">

                            <div class="admin-overview-label">

                                <?= escapeHtml($stat["label"]) ?>

                            </div>

                            <div class="admin-overview-value">

                                <?= (int) $stat["value"] ?>

                            </div>

                        </div>

                        <div class="admin-overview-icon admin-icon-<?=
                            escapeHtml($stat["color"])
                        ?>">

                            <i class="bi bi-<?=
                                escapeHtml($stat["icon"])
                            ?>" aria-hidden="true"></i>

                        </div>

                        <div class="admin-overview-description">

                            <?= escapeHtml($stat["description"]) ?>

                        </div>

                    </div>

                <?php endforeach; ?>

            </div>

            <!-- SYSTEM BREAKDOWN -->

            <div class="mb-3">

                <h2 class="section-title mb-1">
                    System Breakdown
                </h2>

                <p class="small text-muted mb-0">

                    A detailed view of account roles,
                    equipment availability and request decisions.

                </p>

            </div>

            <div class="admin-breakdown-grid">

                <?php foreach ($overviews as $overview): ?>

                    <div class="admin-breakdown-card">

                        <div class="admin-breakdown-heading">

                            <div>

                                <h3 class="admin-breakdown-title">

                                    <?= escapeHtml($overview["title"]) ?>

                                </h3>

                                <p class="admin-breakdown-description">

                                    <?= escapeHtml(
                                        $overview["description"]
                                    ) ?>

                                </p>

                            </div>

                            <div class="admin-breakdown-icon">

                                <i class="bi bi-<?=
                                    escapeHtml($overview["icon"])
                                ?>" aria-hidden="true"></i>

                            </div>

                        </div>

                        <?php foreach ($overview["items"] as $item): ?>

                            <?php

                            $total = (int) $overview["total"];

                            $value = (int) $item["value"];

                            $percentage = $total > 0
                                ? min(100, max(
                                    0,
                                    round(($value / $total) * 100, 1)
                                ))
                                : 0;

                            ?>

                            <div class="admin-breakdown-item">

                                <div class="admin-breakdown-label">

                                    <span>

                                        <?= escapeHtml($item["label"]) ?>

                                    </span>

                                    <strong>

                                        <?= $value ?>

                                    </strong>

                                </div>

                                <div class="admin-progress-track"
                                     role="progressbar"
                                     aria-label="<?= escapeHtml(
                                         $item["label"]
                                     ) ?>"
                                     aria-valuenow="<?= $percentage ?>"
                                     aria-valuemin="0"
                                     aria-valuemax="100">

                                    <div
                                        class="admin-progress-fill admin-progress-<?=
                                            escapeHtml($item["color"])
                                        ?>"
                                        style="width: <?= $percentage ?>%;">
                                    </div>

                                </div>

                            </div>

                        <?php endforeach; ?>

                    </div>

                <?php endforeach; ?>

            </div>

            <!-- USER MANAGEMENT -->

            <?php

            adminSectionStart(
                "users",
                "User Management",
                "Monitor registered accounts, assigned roles and account status.",
                count($users),
                [
                    "User ID",
                    "Name",
                    "Email",
                    "Role",
                    "Status"
                ],
                ["Active", "Inactive"],
                "admin_users.php",
                "Manage Users"
            );

            ?>

            <?php foreach ($users as $user): ?>

                <?php

                $accountStatus =
                    (int) $user["is_active"] === 1
                        ? "Active"
                        : "Inactive";

                ?>

                <tr data-admin-row
                    data-status="<?= escapeHtml($accountStatus) ?>">

                    <td data-label="User ID">

                        <div class="fw-semibold">

                            #<?= (int) $user["user_id"] ?>

                        </div>

                    </td>

                    <td data-label="Name">

                        <div>

                            <span class="fw-medium">

                                <?= escapeHtml($user["name"]) ?>

                            </span>

                            <?php if (
                                (int) $user["user_id"] ===
                                currentUserId()
                            ): ?>

                                <span class="badge bg-light text-dark ms-1">
                                    You
                                </span>

                            <?php endif; ?>

                        </div>

                    </td>

                    <td data-label="Email">

                        <div class="admin-user-email">

                            <?= escapeHtml($user["email"]) ?>

                        </div>

                    </td>

                    <td data-label="Role">

                        <div>

                            <?= adminRoleBadge($user["role"]) ?>

                        </div>

                    </td>

                    <td data-label="Status">

                        <div>

                            <?= adminBadge($accountStatus) ?>

                        </div>

                    </td>

                </tr>

            <?php endforeach; ?>

            <?php adminSectionEnd(
                "No registered accounts match the current filters."
            ); ?>

            <!-- EQUIPMENT INVENTORY -->

            <?php

            $inventoryStatuses = array_values(
                array_unique(
                    array_column($assets, "status")
                )
            );

            sort($inventoryStatuses);

            adminSectionStart(
                "inventory",
                "Equipment Inventory",
                "Monitor registered equipment and current inventory status.",
                count($assets),
                [
                    "Asset ID",
                    "Asset Tag",
                    "Equipment Type",
                    "Status"
                ],
                $inventoryStatuses,
                "admin_assets.php",
                "Manage Equipment"
            );

            ?>

            <?php foreach ($assets as $asset): ?>

                <tr data-admin-row
                    data-status="<?= escapeHtml($asset["status"]) ?>">

                    <td data-label="Asset ID">

                        <div>

                            #<?= (int) $asset["asset_id"] ?>

                        </div>

                    </td>

                    <td data-label="Asset Tag">

                        <div class="fw-semibold">

                            <?= escapeHtml($asset["asset_tag"]) ?>

                        </div>

                    </td>

                    <td data-label="Equipment Type">

                        <div>

                            <?= adminEquipment($asset["asset_type"]) ?>

                        </div>

                    </td>

                    <td data-label="Status">

                        <div>

                            <?= adminBadge($asset["status"]) ?>

                        </div>

                    </td>

                </tr>

            <?php endforeach; ?>

            <?php adminSectionEnd(
                "No equipment matches the current filters."
            ); ?>

            <!-- RECENT EQUIPMENT REQUESTS -->

            <?php

            adminSectionStart(
                "requests",
                "Recent Equipment Requests",
                "Monitor the ten most recent employee requests and approval decisions.",
                count($requests),
                [
                    "Request",
                    "Employee",
                    "Equipment",
                    "Priority",
                    "Submitted",
                    "Status"
                ],
                ["Pending", "Approved", "Rejected"]
            );

            ?>

            <?php foreach ($requests as $request): ?>

                <tr data-admin-row
                    data-status="<?= escapeHtml($request["status"]) ?>">

                    <td data-label="Request">

                        <div class="fw-semibold">

                            #<?= (int) $request["request_id"] ?>

                        </div>

                    </td>

                    <td data-label="Employee">

                        <div>

                            <?= escapeHtml(
                                $request["employee_name"]
                            ) ?>

                        </div>

                    </td>

                    <td data-label="Equipment">

                        <div>

                            <?= adminEquipment(
                                $request["equipment_type"]
                            ) ?>

                        </div>

                    </td>

                    <td data-label="Priority">

                        <div>

                            <?= adminBadge($request["priority"]) ?>

                        </div>

                    </td>

                    <td data-label="Submitted">

                        <div>

                            <?= escapeHtml(adminDate(
                                $request["request_date"]
                            )) ?>

                        </div>

                    </td>

                    <td data-label="Status">

                        <div>

                            <?= adminBadge($request["status"]) ?>

                        </div>

                    </td>

                </tr>

            <?php endforeach; ?>

            <?php adminSectionEnd(
                "No recent equipment requests match the current filters."
            ); ?>

            <!-- RECENT EQUIPMENT ASSIGNMENTS -->

            <?php

            adminSectionStart(
                "assignments",
                "Recent Equipment Assignments",
                "Monitor the ten most recent equipment assignments and returns.",
                count($assignments),
                [
                    "Assignment",
                    "Employee",
                    "Equipment",
                    "Assigned",
                    "Returned",
                    "Status"
                ],
                ["Active", "Returned"]
            );

            ?>

            <?php foreach ($assignments as $assignment): ?>

                <tr data-admin-row
                    data-status="<?= escapeHtml(
                        $assignment["assignment_status"]
                    ) ?>">

                    <td data-label="Assignment">

                        <div class="fw-semibold">

                            #<?= (int) $assignment["assignment_id"] ?>

                        </div>

                    </td>

                    <td data-label="Employee">

                        <div>

                            <?= escapeHtml(
                                $assignment["employee_name"]
                            ) ?>

                        </div>

                    </td>

                    <td data-label="Equipment">

                        <div>

                            <span class="fw-medium">

                                <?= escapeHtml(
                                    $assignment["asset_tag"]
                                ) ?>

                            </span>

                            <div class="small text-muted">

                                <?= escapeHtml(
                                    $assignment["asset_type"]
                                ) ?>

                            </div>

                        </div>

                    </td>

                    <td data-label="Assigned">

                        <div>

                            <?= escapeHtml(adminDate(
                                $assignment["assigned_date"]
                            )) ?>

                        </div>

                    </td>

                    <td data-label="Returned">

                        <div>

                            <?= escapeHtml(adminDate(
                                $assignment["returned_date"]
                            )) ?>

                        </div>

                    </td>

                    <td data-label="Status">

                        <div>

                            <?= adminBadge(
                                $assignment["assignment_status"]
                            ) ?>

                        </div>

                    </td>

                </tr>

            <?php endforeach; ?>

            <?php adminSectionEnd(
                "No recent assignment records match the current filters."
            ); ?>

            <!-- EQUIPMENT RETIREMENT HISTORY -->

            <?php

            adminSectionStart(
                "retirement",
                "Equipment Retirement History",
                "Review retired equipment and associated retirement decisions.",
                count($retiredAssets),
                [
                    "Asset Tag",
                    "Equipment",
                    "Retirement Date",
                    "Reason",
                    "Retired By"
                ]
            );

            ?>

            <?php foreach ($retiredAssets as $asset): ?>

                <tr data-admin-row>

                    <td data-label="Asset Tag">

                        <div class="fw-semibold">

                            <?= escapeHtml($asset["asset_tag"]) ?>

                        </div>

                    </td>

                    <td data-label="Equipment">

                        <div>

                            <?= adminEquipment($asset["asset_type"]) ?>

                        </div>

                    </td>

                    <td data-label="Retirement Date">

                        <div>

                            <?= escapeHtml(adminDate(
                                $asset["retired_date"]
                            )) ?>

                        </div>

                    </td>

                    <td data-label="Reason">

                        <div class="admin-retirement-reason">

                            <?= escapeHtml(
                                $asset["retirement_reason"] ?? "—"
                            ) ?>

                        </div>

                    </td>

                    <td data-label="Retired By">

                        <div>

                            <?= escapeHtml(
                                $asset["retired_by_name"] ?? "Unknown"
                            ) ?>

                        </div>

                    </td>

                </tr>

            <?php endforeach; ?>

            <?php adminSectionEnd(
                "No retirement records match the current search."
            ); ?>

        </main>

        <?php require __DIR__ . "/includes/footer.php"; ?>

    </div>

</div>

<!-- =====================================================
     SEARCH AND FILTER FUNCTIONALITY
====================================================== -->

<script>

document.addEventListener("DOMContentLoaded", function () {

    document.querySelectorAll("[data-admin-section]")
        .forEach(function (section) {

            const search = section.querySelector(
                "[data-admin-search]"
            );

            const status = section.querySelector(
                "[data-admin-status]"
            );

            const clear = section.querySelector(
                "[data-admin-clear]"
            );

            const rows = Array.from(
                section.querySelectorAll("[data-admin-row]")
            );

            const empty = section.querySelector(
                "[data-admin-empty]"
            );

            const count = section.querySelector(
                "[data-record-count]"
            );

            const table = section.querySelector(
                ".table-responsive"
            );

            function applyFilters() {

                const searchValue = search.value
                    .trim()
                    .toLowerCase();

                const statusValue = status
                    ? status.value
                    : "";

                let visible = 0;

                rows.forEach(function (row) {

                    const text = row.textContent.toLowerCase();

                    const matchesSearch =
                        text.includes(searchValue);

                    const matchesStatus =
                        !statusValue ||
                        row.dataset.status === statusValue;

                    const show =
                        matchesSearch && matchesStatus;

                    row.hidden = !show;

                    if (show) {
                        visible++;
                    }

                });

                empty.hidden = visible !== 0;

                table.hidden = visible === 0;

                count.textContent =
                    visible + " of " +
                    rows.length + " records";

            }

            search.addEventListener(
                "input",
                applyFilters
            );

            if (status) {

                status.addEventListener(
                    "change",
                    applyFilters
                );

            }

            clear.addEventListener("click", function () {

                search.value = "";

                if (status) {
                    status.value = "";
                }

                applyFilters();

            });

            applyFilters();

        });

});

</script>

</body>

</html>