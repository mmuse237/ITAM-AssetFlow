<?php

require_once __DIR__ . "/config/auth.php";

$itStaff = requireRole("IT Staff");

$name = $itStaff["name"];

$pageTitle = "Dashboard";
$activePage = "it_dashboard.php";

/* =========================================================
   DATABASE QUERIES
========================================================= */

function itFetchRows($conn, $sql) {
    return $conn->query($sql)->fetch_all(MYSQLI_ASSOC);
}

$requests = itFetchRows($conn, "
    SELECT
        ar.request_id,
        ar.user_id,
        ar.equipment_type,
        ar.priority,
        ar.request_date,
        u.name AS employee_name,
        aa.assignment_id,
        aa.assignment_status,
        a.asset_tag AS assigned_asset
    FROM asset_requests ar
    JOIN users u ON ar.user_id = u.user_id
    LEFT JOIN asset_assignments aa
        ON ar.request_id = aa.request_id
    LEFT JOIN assets a
        ON aa.asset_id = a.asset_id
    WHERE ar.status = 'Approved'
    ORDER BY ar.request_id DESC
");

$assets = itFetchRows($conn, "
    SELECT
        a.asset_id,
        a.asset_tag,
        a.asset_type,
        a.status,
        a.retired_date,
        a.retirement_reason,
        a.retired_by,
        u.name AS retired_by_name
    FROM assets a
    LEFT JOIN users u ON a.retired_by = u.user_id
    ORDER BY a.asset_id ASC
");

$assignments = itFetchRows($conn, "
    SELECT
        aa.assignment_id,
        aa.asset_id,
        aa.request_id,
        aa.assigned_date,
        aa.returned_date,
        aa.assignment_status,
        a.asset_tag,
        a.asset_type,
        u.name AS employee_name
    FROM asset_assignments aa
    JOIN assets a ON aa.asset_id = a.asset_id
    JOIN users u ON aa.user_id = u.user_id
    ORDER BY aa.assignment_id DESC
");

/* =========================================================
   INVENTORY PROCESSING
========================================================= */

$assignedAssetIds = [];
$activeAssignments = [];
$returnedAssignments = [];
$availableAssets = [];
$retirementHistory = [];
$pendingRequests = [];

foreach ($assignments as $assignment) {

    if ($assignment["assignment_status"] === "Active") {

        $activeAssignments[] = $assignment;

        $assignedAssetIds[
            (int) $assignment["asset_id"]
        ] = true;
    }

    if ($assignment["assignment_status"] === "Returned") {
        $returnedAssignments[] = $assignment;
    }
}

foreach ($assets as $asset) {

    if (
        $asset["status"] === "Available" &&
        !isset($assignedAssetIds[(int) $asset["asset_id"]])
    ) {
        $availableAssets[] = $asset;
    }

    if ($asset["status"] === "Retired") {
        $retirementHistory[] = $asset;
    }
}

foreach ($requests as $request) {

    if ($request["assignment_id"] === null) {
        $pendingRequests[] = $request;
    }
}

usort($retirementHistory, function ($a, $b) {

    return strcmp(
        $b["retired_date"] ?? "",
        $a["retired_date"] ?? ""
    );
});

/* =========================================================
   DISPLAY HELPERS
========================================================= */

function itBadge($status) {

    $classes = [
        "Available" => "bg-success",
        "Approved" => "bg-success",
        "Assigned" => "bg-primary",
        "Active" => "bg-primary",
        "Returned" => "bg-secondary",
        "Retired" => "bg-dark",
        "Maintenance" => "bg-warning",
        "Awaiting Assignment" => "bg-warning",
        "High" => "bg-danger",
        "Normal" => "bg-primary",
        "Low" => "bg-secondary"
    ];

    $class = $classes[$status] ?? "bg-secondary";

    return '<span class="badge ' .
        escapeHtml($class) . '">' .
        escapeHtml($status) .
        '</span>';
}

function itDate($value) {

    if (empty($value)) {
        return "—";
    }

    $timestamp = strtotime($value);

    return $timestamp !== false
        ? date("M j, Y", $timestamp)
        : $value;
}

function itEquipmentIcon($type) {

    $icons = [
        "laptop" => "laptop",
        "desktop" => "pc-display",
        "desktop computer" => "pc-display",
        "monitor" => "display",
        "keyboard" => "keyboard",
        "mouse" => "mouse",
        "headset" => "headset"
    ];

    return $icons[strtolower(trim($type))]
        ?? "box-seam";
}

function itEquipment($type) {

    return '<span class="it-equipment-label">' .
        '<i class="bi bi-' .
        escapeHtml(itEquipmentIcon($type)) .
        ' text-muted" aria-hidden="true"></i>' .
        '<span>' . escapeHtml($type) . '</span>' .
        '</span>';
}

function itRequestStatus($request) {

    if ($request["assignment_id"] === null) {
        return "Awaiting Assignment";
    }

    if ($request["assignment_status"] === "Active") {
        return "Assigned";
    }

    return $request["assignment_status"] ?? "Unknown";
}

function itMatchingAssets($availableAssets, $request) {

    return array_filter(
        $availableAssets,
        function ($asset) use ($request) {

            return $asset["asset_type"] ===
                $request["equipment_type"];
        }
    );
}

function itHiddenFields($fields) {

    $fields["csrf_token"] = csrfToken();

    foreach ($fields as $key => $value) {

        echo '<input type="hidden" name="' .
            escapeHtml($key) .
            '" value="' .
            escapeHtml($value) .
            '">';
    }
}

/* =========================================================
   WORKSPACE STATISTICS
========================================================= */

$statistics = [

    [
        "label" => "Approved Requests",
        "value" => count($requests),
        "icon" => "clipboard-check",
        "color" => "primary",
        "description" => "Approved by management"
    ],

    [
        "label" => "Awaiting Assignment",
        "value" => count($pendingRequests),
        "icon" => "clock-history",
        "color" => "warning",
        "description" => "Ready for fulfillment"
    ],

    [
        "label" => "Total Inventory",
        "value" => count($assets),
        "icon" => "boxes",
        "color" => "primary",
        "description" => "All registered equipment"
    ],

    [
        "label" => "Available Assets",
        "value" => count($availableAssets),
        "icon" => "check-circle",
        "color" => "success",
        "description" => "Ready for assignment"
    ],

    [
        "label" => "Active Assignments",
        "value" => count($activeAssignments),
        "icon" => "pc-display",
        "color" => "teal",
        "description" => "Currently assigned"
    ],

    [
        "label" => "Returned Assets",
        "value" => count($returnedAssignments),
        "icon" => "arrow-return-left",
        "color" => "secondary",
        "description" => "Completed returns"
    ],

    [
        "label" => "Retired Assets",
        "value" => count($retirementHistory),
        "icon" => "archive",
        "color" => "danger",
        "description" => "Removed from service"
    ],

    [
        "label" => "Total Assignments",
        "value" => count($assignments),
        "icon" => "clipboard-data",
        "color" => "primary",
        "description" => "All assignment records"
    ]

];

/* =========================================================
   FEEDBACK MESSAGES
========================================================= */

$resultMessage = $_GET["result"] ?? "";

if (!is_string($resultMessage)) {
    $resultMessage = "";
}

$messages = [

    "success" => "Equipment assigned successfully.",

    "returned" => "Equipment returned successfully.",

    "retired" => "Equipment retired successfully.",

    "duplicate" => "This request has already been fulfilled.",

    "unavailable" =>
        "The selected equipment is unavailable for this operation.",

    "invalid" =>
        "Invalid request. Please check the submitted information.",

    "error" =>
        "Unable to complete the operation. Please try again."

];

/* =========================================================
   REUSABLE TABLE COMPONENTS
========================================================= */

function itSectionStart(
    $id,
    $title,
    $description,
    $count,
    $columns,
    $filters = []
) {
?>

    <section
        id="<?= escapeHtml($id) ?>"
        class="card it-section mb-4"
        data-it-section
    >

        <div class="card-header it-section-header">

            <div>

                <h2 class="section-title mb-1">
                    <?= escapeHtml($title) ?>
                </h2>

                <p class="small text-muted mb-0">
                    <?= escapeHtml($description) ?>
                </p>

            </div>

            <span class="small text-muted"
                  data-record-count
                  aria-live="polite">

                <?= (int) $count ?> records

            </span>

        </div>

        <div class="card-body it-filter-body">

            <div class="it-filter-toolbar">

                <div class="it-search-field">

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
                            class="form-control"
                            id="<?= escapeHtml($id) ?>Search"
                            placeholder="Search records..."
                            data-it-search
                        >

                    </div>

                </div>

                <?php if (!empty($filters)): ?>

                    <div class="it-filter-field">

                        <label
                            class="form-label small"
                            for="<?= escapeHtml($id) ?>Status">

                            Status

                        </label>

                        <select
                            id="<?= escapeHtml($id) ?>Status"
                            class="form-select"
                            data-it-status
                        >

                            <option value="">
                                All Statuses
                            </option>

                            <?php foreach ($filters as $filter): ?>

                                <option value="<?= escapeHtml($filter) ?>">
                                    <?= escapeHtml($filter) ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                <?php endif; ?>

                <button
                    type="button"
                    class="btn btn-outline-secondary it-clear-button"
                    data-it-clear
                >

                    <i class="bi bi-arrow-counterclockwise me-1"
                       aria-hidden="true"></i>

                    Clear Filters

                </button>

            </div>

        </div>

        <div class="table-responsive">

            <table class="table table-hover align-middle
                          mobile-card-table it-data-table mb-0">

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

function itSectionEnd($emptyMessage) {
?>

                </tbody>

            </table>

        </div>

        <div class="empty-state p-4 text-center"
             data-it-empty hidden>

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

    <title>IT Staff Dashboard | AssetFlow</title>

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

        .it-dashboard {
            width: 100%;
            max-width: 100%;
            min-width: 0;
        }

        /* ================================================
           WORKSPACE OVERVIEW
        ================================================ */

        .it-stats-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 16px;
            margin-bottom: 24px;
            width: 100%;
            min-width: 0;
        }

        .it-overview-card {
            position: relative;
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

        .it-overview-content {
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            gap: 10px;
            min-width: 0;
        }

        .it-overview-label {
            color: #64748b;
            font-size: 0.85rem;
            font-weight: 500;
            line-height: 1.4;
            margin: 0;
            overflow-wrap: anywhere;
        }

        .it-overview-value {
            color: #0f172a;
            font-size: 2rem;
            font-weight: 700;
            line-height: 1;
            margin: 0;
            font-variant-numeric: tabular-nums;
        }

        .it-overview-description {
            grid-column: 1 / -1;
            color: #64748b;
            font-size: 0.75rem;
            line-height: 1.4;
            margin: 0;
            overflow-wrap: anywhere;
        }

        .it-overview-icon {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 42px;
            height: 42px;
            border-radius: 11px;
            font-size: 1.15rem;
        }

        .it-icon-primary {
            background: #eff6ff;
            color: #2563eb;
        }

        .it-icon-warning {
            background: #fef3c7;
            color: #b45309;
        }

        .it-icon-success {
            background: #dcfce7;
            color: #15803d;
        }

        .it-icon-teal {
            background: #ccfbf1;
            color: #0f766e;
        }

        .it-icon-secondary {
            background: #f1f5f9;
            color: #64748b;
        }

        .it-icon-danger {
            background: #fee2e2;
            color: #b91c1c;
        }

        /* ================================================
           TABLES AND FILTERS
        ================================================ */

        .it-section {
            min-width: 0;
            width: 100%;
            max-width: 100%;
        }

        .it-section-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 10px;
        }

        .it-section-header > div {
            min-width: 0;
        }

        .it-filter-body {
            padding: 16px 20px;
        }

        .it-filter-toolbar {
            display: flex;
            align-items: flex-end;
            flex-wrap: wrap;
            gap: 12px;
        }

        .it-search-field {
            flex: 2 1 220px;
            min-width: 0;
        }

        .it-filter-field {
            flex: 1 1 160px;
            min-width: 0;
        }

        .it-clear-button {
            min-height: 42px;
        }

        .it-equipment-label {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            min-width: 0;
        }

        .it-equipment-label span {
            overflow-wrap: anywhere;
        }

        .it-data-table {
            width: 100%;
        }

        .it-data-table td {
            vertical-align: middle;
            overflow-wrap: anywhere;
        }

        .it-data-table .btn {
            white-space: normal;
        }

        .it-retirement-reason {
            max-width: 280px;
            white-space: normal;
            overflow-wrap: anywhere;
        }

        .it-section [hidden] {
            display: none !important;
        }

        .it-modal-summary {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 16px;
            overflow-wrap: anywhere;
        }

        .it-modal-summary p:last-child {
            margin-bottom: 0;
        }

        /* ================================================
           TABLET AND SMALLER DESKTOP
        ================================================ */

        @media (max-width: 1199.98px) {

            .it-stats-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 14px;
            }

            .it-overview-card {
                min-height: 118px;
                padding: 16px;
            }

        }

        /* ================================================
           MOBILE RESPONSIVENESS
        ================================================ */

        @media (max-width: 767.98px) {

            .it-dashboard,
            .it-section,
            .it-section .table-responsive {
                width: 100%;
                max-width: 100%;
                min-width: 0;
            }

            .it-stats-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 10px;
                margin-bottom: 20px;
            }

            .it-overview-card {
                grid-template-columns: minmax(0, 1fr) 30px;
                column-gap: 6px;
                row-gap: 8px;
                min-height: 116px;
                padding: 12px;
                border-radius: 12px;
            }

            .it-overview-content {
                gap: 8px;
            }

            .it-overview-label {
                font-size: 0.75rem;
            }

            .it-overview-value {
                font-size: 1.65rem;
            }

            .it-overview-description {
                font-size: 0.7rem;
            }

            .it-overview-icon {
                width: 30px;
                height: 30px;
                border-radius: 8px;
                font-size: 0.9rem;
            }

            .it-filter-body {
                padding: 16px;
            }

            .it-filter-toolbar {
                flex-direction: column;
                align-items: stretch;
            }

            .it-search-field,
            .it-filter-field {
                flex: 0 0 auto;
                width: 100%;
            }

            .it-clear-button {
                width: 100%;
            }

            /* Convert desktop tables into mobile cards */

            .it-section .table-responsive {
                position: relative;
                overflow: visible;
                padding: 12px;
            }

            .it-data-table,
            .it-data-table tbody {
                display: block;
                width: 100%;
                min-width: 0;
                max-width: 100%;
            }

            .it-data-table > thead {
                position: absolute;
                top: 0;
                left: 0;
                width: 1px;
                height: 1px;
                max-width: 1px;
                overflow: hidden;
                clip-path: inset(50%);
            }

            .it-data-table > thead > tr,
            .it-data-table > thead > tr > th {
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

            .it-data-table > tbody > tr {
                display: block;
                width: 100%;
                max-width: 100%;
                min-width: 0;
                padding: 8px 12px;
                margin-bottom: 12px;
                background: #ffffff;
                border: 1px solid #e2e8f0;
                border-radius: 12px;
            }

            .it-data-table > tbody > tr:last-child {
                margin-bottom: 0;
            }

            .it-data-table > tbody > tr > td {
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

            .it-data-table > tbody > tr > td::before {
                content: attr(data-label);
                color: #64748b;
                font-size: 0.75rem;
                font-weight: 600;
                text-align: left;
            }

            .it-data-table > tbody > tr > td > div {
                min-width: 0;
                max-width: 100%;
                overflow-wrap: anywhere;
            }

            .it-data-table > tbody > tr > td:last-child {
                border-bottom: 0;
            }

            .it-data-table > tbody > tr > td.it-action-cell {
                display: flex;
                flex-direction: column;
                align-items: stretch;
                text-align: left;
            }

            .it-action-cell .btn {
                width: 100%;
                min-height: 42px;
            }

            .it-retirement-reason {
                max-width: 100%;
            }

            .it-equipment-label {
                justify-content: flex-end;
            }

            .it-dashboard .badge {
                white-space: normal;
                overflow-wrap: anywhere;
            }

        }

        @media (max-width: 359.98px) {

            .it-stats-grid {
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

        <main class="app-content it-dashboard"
              id="mainContent">

            <!-- PAGE HEADING -->

            <div class="page-heading">

                <div class="page-heading-content">

                    <div class="small text-muted mb-2">
                        IT Staff Workspace
                    </div>

                    <h1 class="page-title">
                        IT Staff Dashboard
                    </h1>

                    <p class="page-description">

                        Welcome back, <?= escapeHtml($name) ?>.
                        Manage equipment fulfillment,
                        inventory and the asset lifecycle.

                    </p>

                </div>

                <div class="page-actions">

                    <a href="#approved-requests"
                       class="btn btn-primary">

                        <i class="bi bi-clipboard-check me-1"
                           aria-hidden="true"></i>

                        Review Approved Requests

                    </a>

                </div>

            </div>

            <!-- NOTIFICATIONS -->

            <?php if (isset($messages[$resultMessage])): ?>

                <?php

                $success = in_array(
                    $resultMessage,
                    ["success", "returned", "retired"],
                    true
                );

                ?>

                <div class="alert alert-dismissible fade show
                            <?= $success
                                ? "alert-success"
                                : "alert-danger" ?>"
                     role="alert">

                    <i class="bi bi-<?= $success
                        ? "check-circle"
                        : "exclamation-circle" ?> me-2"
                       aria-hidden="true"></i>

                    <?= escapeHtml($messages[$resultMessage]) ?>

                    <button
                        type="button"
                        class="btn-close"
                        data-bs-dismiss="alert"
                        aria-label="Dismiss notification">
                    </button>

                </div>

            <?php endif; ?>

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

            <div class="it-stats-grid">

                <?php foreach ($statistics as $stat): ?>

                    <div class="it-overview-card">

                        <div class="it-overview-content">

                            <div class="it-overview-label">
                                <?= escapeHtml($stat["label"]) ?>
                            </div>

                            <div class="it-overview-value">
                                <?= (int) $stat["value"] ?>
                            </div>

                        </div>

                        <div class="it-overview-icon it-icon-<?=
                            escapeHtml($stat["color"])
                        ?>">

                            <i class="bi bi-<?=
                                escapeHtml($stat["icon"])
                            ?>" aria-hidden="true"></i>

                        </div>

                        <div class="it-overview-description">

                            <?= escapeHtml(
                                $stat["description"]
                            ) ?>

                        </div>

                    </div>

                <?php endforeach; ?>

            </div>

            <!-- APPROVED EQUIPMENT REQUESTS -->

            <?php

            itSectionStart(
                "approved-requests",
                "Approved Equipment Requests",
                "Assign available equipment to approved employee requests.",
                count($requests),
                [
                    "Request ID",
                    "Employee",
                    "Equipment",
                    "Priority",
                    "Fulfillment",
                    "Actions"
                ],
                [
                    "Awaiting Assignment",
                    "Assigned",
                    "Returned"
                ]
            );

            ?>

            <?php foreach ($requests as $request): ?>

                <?php

                $requestId = (int) $request["request_id"];

                $fulfillment = itRequestStatus($request);

                $matchingAssets = itMatchingAssets(
                    $availableAssets,
                    $request
                );

                ?>

                <tr data-it-row
                    data-status="<?= escapeHtml($fulfillment) ?>">

                    <td data-label="Request ID">

                        <div class="fw-semibold">
                            #<?= $requestId ?>
                        </div>

                    </td>

                    <td data-label="Employee">

                        <div>
                            <?= escapeHtml($request["employee_name"]) ?>
                        </div>

                    </td>

                    <td data-label="Equipment">

                        <div>
                            <?= itEquipment($request["equipment_type"]) ?>
                        </div>

                    </td>

                    <td data-label="Priority">

                        <div>
                            <?= itBadge($request["priority"]) ?>
                        </div>

                    </td>

                    <td data-label="Fulfillment">

                        <div>

                            <?= itBadge($fulfillment) ?>

                            <?php if ($request["assigned_asset"]): ?>

                                <div class="small text-muted mt-1">

                                    <?= escapeHtml(
                                        $request["assigned_asset"]
                                    ) ?>

                                </div>

                            <?php endif; ?>

                        </div>

                    </td>

                    <td data-label="Actions"
                        class="it-action-cell">

                        <div>

                            <?php if (
                                $request["assignment_id"] !== null
                            ): ?>

                                <span class="small text-muted">

                                    <i class="bi bi-check2-circle me-1"
                                       aria-hidden="true"></i>

                                    Fulfilled

                                </span>

                            <?php elseif (!empty($matchingAssets)): ?>

                                <button
                                    type="button"
                                    class="btn btn-primary btn-sm"
                                    data-bs-toggle="modal"
                                    data-bs-target="#assignModal<?= $requestId ?>"
                                >

                                    <i class="bi bi-plus-circle me-1"
                                       aria-hidden="true"></i>

                                    Assign Equipment

                                </button>

                            <?php else: ?>

                                <span class="small text-muted">
                                    No matching assets available
                                </span>

                            <?php endif; ?>

                        </div>

                    </td>

                </tr>

            <?php endforeach; ?>

            <?php itSectionEnd(
                "No approved requests match the current filters."
            ); ?>

            <!-- ACTIVE EQUIPMENT ASSIGNMENTS -->

            <?php

            itSectionStart(
                "active-assignments",
                "Active Equipment Assignments",
                "Manage assigned equipment and process returns.",
                count($activeAssignments),
                [
                    "Assignment",
                    "Employee",
                    "Asset Tag",
                    "Request",
                    "Assigned Date",
                    "Actions"
                ]
            );

            ?>

            <?php foreach ($activeAssignments as $assignment): ?>

                <?php

                $assignmentId =
                    (int) $assignment["assignment_id"];

                ?>

                <tr data-it-row>

                    <td data-label="Assignment">

                        <div class="fw-semibold">
                            #<?= $assignmentId ?>
                        </div>

                    </td>

                    <td data-label="Employee">

                        <div>

                            <?= escapeHtml(
                                $assignment["employee_name"]
                            ) ?>

                        </div>

                    </td>

                    <td data-label="Asset Tag">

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

                    <td data-label="Request">

                        <div>

                            <?= $assignment["request_id"] !== null
                                ? "#" . (int) $assignment["request_id"]
                                : "—" ?>

                        </div>

                    </td>

                    <td data-label="Assigned Date">

                        <div>

                            <?= escapeHtml(itDate(
                                $assignment["assigned_date"]
                            )) ?>

                        </div>

                    </td>

                    <td data-label="Actions"
                        class="it-action-cell">

                        <div>

                            <button
                                type="button"
                                class="btn btn-outline-primary btn-sm"
                                data-bs-toggle="modal"
                                data-bs-target="#returnModal<?= $assignmentId ?>"
                            >

                                <i class="bi bi-arrow-return-left me-1"
                                   aria-hidden="true"></i>

                                Process Return

                            </button>

                        </div>

                    </td>

                </tr>

            <?php endforeach; ?>

            <?php itSectionEnd(
                "No active assignments match the current search."
            ); ?>

            <!-- EQUIPMENT INVENTORY -->

            <?php

            $inventoryStatuses = array_values(
                array_unique(
                    array_column($assets, "status")
                )
            );

            sort($inventoryStatuses);

            itSectionStart(
                "inventory",
                "Equipment Inventory",
                "Monitor equipment availability and retirement eligibility.",
                count($assets),
                [
                    "Asset ID",
                    "Asset Tag",
                    "Equipment Type",
                    "Status",
                    "Actions"
                ],
                $inventoryStatuses
            );

            ?>

            <?php foreach ($assets as $asset): ?>

                <?php

                $assetId = (int) $asset["asset_id"];

                $canRetire =
                    $asset["status"] === "Available" &&
                    !isset($assignedAssetIds[$assetId]);

                ?>

                <tr data-it-row
                    data-status="<?= escapeHtml($asset["status"]) ?>">

                    <td data-label="Asset ID">

                        <div>
                            #<?= $assetId ?>
                        </div>

                    </td>

                    <td data-label="Asset Tag">

                        <div class="fw-semibold">
                            <?= escapeHtml($asset["asset_tag"]) ?>
                        </div>

                    </td>

                    <td data-label="Equipment Type">

                        <div>
                            <?= itEquipment($asset["asset_type"]) ?>
                        </div>

                    </td>

                    <td data-label="Status">

                        <div>
                            <?= itBadge($asset["status"]) ?>
                        </div>

                    </td>

                    <td data-label="Actions"
                        class="it-action-cell">

                        <div>

                            <?php if ($canRetire): ?>

                                <button
                                    type="button"
                                    class="btn btn-outline-danger btn-sm"
                                    data-bs-toggle="modal"
                                    data-bs-target="#retireModal<?= $assetId ?>"
                                >

                                    <i class="bi bi-archive me-1"
                                       aria-hidden="true"></i>

                                    Retire Asset

                                </button>

                            <?php elseif (
                                $asset["status"] === "Retired"
                            ): ?>

                                <span class="small text-muted">

                                    <i class="bi bi-lock me-1"
                                       aria-hidden="true"></i>

                                    Permanently retired

                                </span>

                            <?php elseif (
                                $asset["status"] === "Assigned" ||
                                isset($assignedAssetIds[$assetId])
                            ): ?>

                                <span class="small text-muted">
                                    Return required
                                </span>

                            <?php else: ?>

                                <span class="small text-muted">
                                    Not eligible
                                </span>

                            <?php endif; ?>

                        </div>

                    </td>

                </tr>

            <?php endforeach; ?>

            <?php itSectionEnd(
                "No equipment matches the current filters."
            ); ?>

            <!-- ASSIGNMENT HISTORY -->

            <?php

            itSectionStart(
                "assignment-history",
                "Equipment Assignment History",
                "View current and previous equipment assignments.",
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

                <tr data-it-row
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

                            <?= escapeHtml(itDate(
                                $assignment["assigned_date"]
                            )) ?>

                        </div>

                    </td>

                    <td data-label="Returned">

                        <div>

                            <?= escapeHtml(itDate(
                                $assignment["returned_date"]
                            )) ?>

                        </div>

                    </td>

                    <td data-label="Status">

                        <div>

                            <?= itBadge(
                                $assignment["assignment_status"]
                            ) ?>

                        </div>

                    </td>

                </tr>

            <?php endforeach; ?>

            <?php itSectionEnd(
                "No assignment records match the current filters."
            ); ?>

            <!-- RETIREMENT HISTORY -->

            <?php

            itSectionStart(
                "retirement-history",
                "Equipment Retirement History",
                "Maintain a permanent record of retired equipment.",
                count($retirementHistory),
                [
                    "Asset Tag",
                    "Equipment",
                    "Retirement Date",
                    "Reason",
                    "Retired By",
                    "Status"
                ]
            );

            ?>

            <?php foreach ($retirementHistory as $asset): ?>

                <tr data-it-row>

                    <td data-label="Asset Tag">

                        <div class="fw-semibold">
                            <?= escapeHtml($asset["asset_tag"]) ?>
                        </div>

                    </td>

                    <td data-label="Equipment">

                        <div>
                            <?= itEquipment($asset["asset_type"]) ?>
                        </div>

                    </td>

                    <td data-label="Retirement Date">

                        <div>

                            <?= escapeHtml(itDate(
                                $asset["retired_date"]
                            )) ?>

                        </div>

                    </td>

                    <td data-label="Reason">

                        <div class="it-retirement-reason">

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

                    <td data-label="Status">

                        <div>
                            <?= itBadge("Retired") ?>
                        </div>

                    </td>

                </tr>

            <?php endforeach; ?>

            <?php itSectionEnd(
                "No retirement records match the current search."
            ); ?>

        </main>

        <?php require __DIR__ . "/includes/footer.php"; ?>

    </div>

</div>

<!-- =====================================================
     EQUIPMENT ASSIGNMENT MODALS
====================================================== -->

<?php foreach ($pendingRequests as $request): ?>

    <?php

    $requestId = (int) $request["request_id"];

    $matchingAssets = itMatchingAssets(
        $availableAssets,
        $request
    );

    if (empty($matchingAssets)) {
        continue;
    }

    ?>

    <div class="modal fade"
         id="assignModal<?= $requestId ?>"
         tabindex="-1"
         aria-labelledby="assignTitle<?= $requestId ?>"
         aria-hidden="true">

        <div class="modal-dialog modal-dialog-centered
                    modal-dialog-scrollable">

            <div class="modal-content">

                <form action="actions/assign_asset.php"
                      method="POST">

                    <?php itHiddenFields([
                        "request_id" => $requestId
                    ]); ?>

                    <div class="modal-header">

                        <h2 class="modal-title fs-5"
                            id="assignTitle<?= $requestId ?>">

                            Assign Equipment

                        </h2>

                        <button
                            type="button"
                            class="btn-close"
                            data-bs-dismiss="modal"
                            aria-label="Close">
                        </button>

                    </div>

                    <div class="modal-body">

                        <div class="it-modal-summary mb-3">

                            <p class="mb-2">

                                <strong>Request:</strong>
                                #<?= $requestId ?>

                            </p>

                            <p class="mb-2">

                                <strong>Employee:</strong>

                                <?= escapeHtml(
                                    $request["employee_name"]
                                ) ?>

                            </p>

                            <p>

                                <strong>Equipment:</strong>

                                <?= escapeHtml(
                                    $request["equipment_type"]
                                ) ?>

                            </p>

                        </div>

                        <div class="mb-3">

                            <label
                                for="assetSelect<?= $requestId ?>"
                                class="form-label">

                                Available Equipment

                            </label>

                            <select
                                name="asset_id"
                                id="assetSelect<?= $requestId ?>"
                                class="form-select"
                                required>

                                <option value="">
                                    Select an available asset
                                </option>

                                <?php foreach (
                                    $matchingAssets as $asset
                                ): ?>

                                    <option value="<?=
                                        (int) $asset["asset_id"]
                                    ?>">

                                        <?= escapeHtml(
                                            $asset["asset_tag"]
                                        ) ?>

                                        — <?= escapeHtml(
                                            $asset["asset_type"]
                                        ) ?>

                                    </option>

                                <?php endforeach; ?>

                            </select>

                            <div class="form-text">

                                Only available equipment matching
                                the requested type is displayed.

                            </div>

                        </div>

                        <div class="alert alert-info small mb-0">

                            <i class="bi bi-info-circle me-1"
                               aria-hidden="true"></i>

                            Confirming this assignment will update
                            the equipment inventory and employee
                            assignment record.

                        </div>

                    </div>

                    <div class="modal-footer">

                        <button
                            type="button"
                            class="btn btn-outline-secondary"
                            data-bs-dismiss="modal">

                            Cancel

                        </button>

                        <button
                            type="submit"
                            class="btn btn-primary">

                            Confirm Assignment

                        </button>

                    </div>

                </form>

            </div>

        </div>

    </div>

<?php endforeach; ?>

<!-- =====================================================
     EQUIPMENT RETURN MODALS
====================================================== -->

<?php foreach ($activeAssignments as $assignment): ?>

    <?php

    $assignmentId = (int) $assignment["assignment_id"];

    ?>

    <div class="modal fade"
         id="returnModal<?= $assignmentId ?>"
         tabindex="-1"
         aria-labelledby="returnTitle<?= $assignmentId ?>"
         aria-hidden="true">

        <div class="modal-dialog modal-dialog-centered
                    modal-dialog-scrollable">

            <div class="modal-content">

                <form action="actions/return_asset.php"
                      method="POST">

                    <?php itHiddenFields([
                        "assignment_id" => $assignmentId
                    ]); ?>

                    <div class="modal-header">

                        <h2 class="modal-title fs-5"
                            id="returnTitle<?= $assignmentId ?>">

                            Process Equipment Return

                        </h2>

                        <button
                            type="button"
                            class="btn-close"
                            data-bs-dismiss="modal"
                            aria-label="Close">
                        </button>

                    </div>

                    <div class="modal-body">

                        <p>

                            Confirm that the employee has
                            physically returned this equipment.

                        </p>

                        <div class="it-modal-summary mb-3">

                            <p class="mb-2">

                                <strong>Assignment:</strong>
                                #<?= $assignmentId ?>

                            </p>

                            <p class="mb-2">

                                <strong>Employee:</strong>

                                <?= escapeHtml(
                                    $assignment["employee_name"]
                                ) ?>

                            </p>

                            <p>

                                <strong>Asset Tag:</strong>

                                <?= escapeHtml(
                                    $assignment["asset_tag"]
                                ) ?>

                            </p>

                        </div>

                        <div class="alert alert-info small mb-0">

                            The assignment will be marked as returned,
                            and the equipment will become available
                            for future assignments.

                        </div>

                    </div>

                    <div class="modal-footer">

                        <button
                            type="button"
                            class="btn btn-outline-secondary"
                            data-bs-dismiss="modal">

                            Cancel

                        </button>

                        <button
                            type="submit"
                            class="btn btn-primary">

                            Confirm Return

                        </button>

                    </div>

                </form>

            </div>

        </div>

    </div>

<?php endforeach; ?>

<!-- =====================================================
     EQUIPMENT RETIREMENT MODALS
====================================================== -->

<?php foreach ($availableAssets as $asset): ?>

    <?php $assetId = (int) $asset["asset_id"]; ?>

    <div class="modal fade"
         id="retireModal<?= $assetId ?>"
         tabindex="-1"
         aria-labelledby="retireTitle<?= $assetId ?>"
         aria-hidden="true">

        <div class="modal-dialog modal-dialog-centered
                    modal-dialog-scrollable">

            <div class="modal-content">

                <form action="actions/retire_asset.php"
                      method="POST">

                    <?php itHiddenFields([
                        "asset_id" => $assetId
                    ]); ?>

                    <div class="modal-header">

                        <h2 class="modal-title fs-5"
                            id="retireTitle<?= $assetId ?>">

                            Retire Equipment

                        </h2>

                        <button
                            type="button"
                            class="btn-close"
                            data-bs-dismiss="modal"
                            aria-label="Close">
                        </button>

                    </div>

                    <div class="modal-body">

                        <div class="it-modal-summary mb-3">

                            <p class="mb-2">

                                <strong>Asset Tag:</strong>

                                <?= escapeHtml($asset["asset_tag"]) ?>

                            </p>

                            <p>

                                <strong>Equipment:</strong>

                                <?= escapeHtml($asset["asset_type"]) ?>

                            </p>

                        </div>

                        <div class="alert alert-warning small">

                            <i class="bi bi-exclamation-triangle me-1"
                               aria-hidden="true"></i>

                            Retirement permanently removes this
                            equipment from available inventory.
                            Existing assignment history is preserved.

                        </div>

                        <label
                            for="retirementReason<?= $assetId ?>"
                            class="form-label">

                            Retirement Reason

                        </label>

                        <textarea
                            name="retirement_reason"
                            id="retirementReason<?= $assetId ?>"
                            class="form-control"
                            rows="3"
                            maxlength="255"
                            placeholder="Explain why this equipment is being retired."
                            required></textarea>

                        <div class="form-text">
                            Maximum 255 characters.
                        </div>

                    </div>

                    <div class="modal-footer">

                        <button
                            type="button"
                            class="btn btn-outline-secondary"
                            data-bs-dismiss="modal">

                            Cancel

                        </button>

                        <button
                            type="submit"
                            class="btn btn-danger">

                            Confirm Retirement

                        </button>

                    </div>

                </form>

            </div>

        </div>

    </div>

<?php endforeach; ?>

<!-- =====================================================
     SEARCH AND FILTER FUNCTIONALITY
====================================================== -->

<script>

document.addEventListener("DOMContentLoaded", function () {

    document.querySelectorAll("[data-it-section]")
        .forEach(function (section) {

            const search = section.querySelector(
                "[data-it-search]"
            );

            const status = section.querySelector(
                "[data-it-status]"
            );

            const clear = section.querySelector(
                "[data-it-clear]"
            );

            const rows = Array.from(
                section.querySelectorAll("[data-it-row]")
            );

            const empty = section.querySelector(
                "[data-it-empty]"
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