<?php

require_once __DIR__ . "/config/auth.php";

$admin = requireRole("Administrator");

$name = $admin["name"];
$pageTitle = "Equipment Management";
$activePage = "admin_assets.php";

$error = "";

$messages = [
    "created" => "Equipment registered successfully.",
    "updated" => "Equipment information updated successfully."
];

$result = $_GET["result"] ?? "";

$success = is_string($result)
    ? ($messages[$result] ?? "")
    : "";

/* =========================================================
   VALIDATION AND MANAGEMENT HELPERS
========================================================= */

function assetFormText($field) {

    $value = $_POST[$field] ?? "";

    return is_string($value)
        ? trim($value)
        : "";
}

function validateAssetInformation($tag, $type) {

    if (
        $tag === "" ||
        strlen($tag) > 50 ||
        !preg_match("/^[A-Za-z0-9_-]+$/", $tag)
    ) {
        throw new DomainException(
            "Enter a valid asset tag using letters, numbers, hyphens or underscores."
        );
    }

    if ($type === "" || strlen($type) > 50) {
        throw new DomainException(
            "Select a valid equipment type."
        );
    }
}

function redirectAssetManagement($result) {

    header(
        "Location: admin_assets.php?result=" .
        urlencode($result)
    );

    exit;
}

function assetStatusClass($status) {

    switch ($status) {

        case "Available":
            return "bg-success";

        case "Assigned":
            return "bg-primary";

        case "Retired":
            return "bg-dark";

        case "Maintenance":
            return "bg-warning text-dark";

        default:
            return "bg-secondary";
    }
}

function canEditAsset($asset) {

    return
        $asset["status"] === "Available" &&
        (int) $asset["assignment_count"] === 0 &&
        (int) $asset["active_assignment_count"] === 0;
}

function equipmentIcon($type) {

    $type = strtolower($type);

    if (strpos($type, "laptop") !== false) {
        return "laptop";
    }

    if (strpos($type, "desktop") !== false) {
        return "pc-display";
    }

    if (strpos($type, "monitor") !== false) {
        return "display";
    }

    if (strpos($type, "keyboard") !== false) {
        return "keyboard";
    }

    if (strpos($type, "mouse") !== false) {
        return "mouse";
    }

    if (strpos($type, "headset") !== false) {
        return "headset";
    }

    if (strpos($type, "printer") !== false) {
        return "printer";
    }

    return "box-seam";
}

/* =========================================================
   RETRIEVE EQUIPMENT TYPES
========================================================= */

$typeRows = $conn->query("
    SELECT asset_type AS equipment_type
    FROM assets

    UNION

    SELECT equipment_type
    FROM asset_requests

    ORDER BY equipment_type ASC
")->fetch_all(MYSQLI_ASSOC);

$equipmentTypes = array_column(
    $typeRows,
    "equipment_type"
);

/* =========================================================
   PROCESS MANAGEMENT OPERATIONS
========================================================= */

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    requireCsrfToken();

    $action = assetFormText("action");

    $transactionStarted = false;

    try {

        $assetTag = strtoupper(
            assetFormText("asset_tag")
        );

        $assetType = assetFormText("asset_type");

        validateAssetInformation(
            $assetTag,
            $assetType
        );

        if (!in_array(
            $assetType,
            $equipmentTypes,
            true
        )) {
            throw new DomainException(
                "Select an existing equipment type."
            );
        }

        /* REGISTER NEW EQUIPMENT */

        if ($action === "create") {

            $stmt = $conn->prepare("
                INSERT INTO assets (
                    asset_tag,
                    asset_type,
                    status
                )
                VALUES (?, ?, 'Available')
            ");

            $stmt->bind_param(
                "ss",
                $assetTag,
                $assetType
            );

            if (!$stmt->execute()) {
                throw new RuntimeException(
                    "Unable to register equipment."
                );
            }

            $stmt->close();

            redirectAssetManagement("created");
        }

        /* UPDATE EXISTING EQUIPMENT */

        if ($action === "update") {

            $assetId = filter_var(
                $_POST["asset_id"] ?? null,
                FILTER_VALIDATE_INT
            );

            if (!$assetId || $assetId < 1) {
                throw new DomainException(
                    "Invalid equipment record."
                );
            }

            $conn->begin_transaction();

            $transactionStarted = true;

            /* LOCK EQUIPMENT RECORD */

            $stmt = $conn->prepare("
                SELECT
                    asset_id,
                    asset_tag,
                    asset_type,
                    status
                FROM assets
                WHERE asset_id = ?
                FOR UPDATE
            ");

            $stmt->bind_param("i", $assetId);
            $stmt->execute();

            $asset = $stmt
                ->get_result()
                ->fetch_assoc();

            $stmt->close();

            if (!$asset) {
                throw new DomainException(
                    "Equipment record not found."
                );
            }

            /* PROTECT ASSIGNED AND RETIRED EQUIPMENT */

            if ($asset["status"] !== "Available") {
                throw new DomainException(
                    "Only available equipment can be edited."
                );
            }

            /* CHECK ASSIGNMENT HISTORY */

            $stmt = $conn->prepare("
                SELECT
                    COUNT(*) AS total_assignments,
                    COALESCE(
                        SUM(assignment_status = 'Active'),
                        0
                    ) AS active_assignments
                FROM asset_assignments
                WHERE asset_id = ?
            ");

            $stmt->bind_param("i", $assetId);
            $stmt->execute();

            $history = $stmt
                ->get_result()
                ->fetch_assoc();

            $stmt->close();

            if (
                (int) $history["active_assignments"] > 0
            ) {
                throw new DomainException(
                    "Equipment with an active assignment cannot be edited."
                );
            }

            /* PRESERVE HISTORICAL ASSET IDENTITY */

            if (
                (int) $history["total_assignments"] > 0 &&
                (
                    $assetTag !== $asset["asset_tag"] ||
                    $assetType !== $asset["asset_type"]
                )
            ) {
                throw new DomainException(
                    "Equipment with assignment history cannot have its asset tag or equipment type changed."
                );
            }

            $stmt = $conn->prepare("
                UPDATE assets
                SET
                    asset_tag = ?,
                    asset_type = ?
                WHERE asset_id = ?
                AND status = 'Available'
            ");

            $stmt->bind_param(
                "ssi",
                $assetTag,
                $assetType,
                $assetId
            );

            if (!$stmt->execute()) {
                throw new RuntimeException(
                    "Unable to update equipment."
                );
            }

            $stmt->close();

            $conn->commit();

            $transactionStarted = false;

            redirectAssetManagement("updated");
        }

        throw new DomainException(
            "Invalid equipment management operation."
        );

    } catch (mysqli_sql_exception $e) {

        if ($transactionStarted) {
            $conn->rollback();
        }

        if ((int) $e->getCode() === 1062) {

            $error = "This asset tag is already registered.";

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

/* =========================================================
   RETRIEVE INVENTORY
========================================================= */

$assets = $conn->query("
    SELECT
        a.asset_id,
        a.asset_tag,
        a.asset_type,
        a.status,
        a.retired_date,
        a.retirement_reason,
        u.name AS retired_by_name,

        (
            SELECT COUNT(*)
            FROM asset_assignments aa
            WHERE aa.asset_id = a.asset_id
        ) AS assignment_count,

        (
            SELECT COUNT(*)
            FROM asset_assignments aa
            WHERE aa.asset_id = a.asset_id
            AND aa.assignment_status = 'Active'
        ) AS active_assignment_count

    FROM assets a

    LEFT JOIN users u
        ON a.retired_by = u.user_id

    ORDER BY a.asset_id ASC
")->fetch_all(MYSQLI_ASSOC);

/* =========================================================
   INVENTORY STATISTICS
========================================================= */

$stats = $conn->query("
    SELECT
        COUNT(*) AS total_assets,

        COALESCE(
            SUM(status = 'Available'), 0
        ) AS available_assets,

        COALESCE(
            SUM(status = 'Assigned'), 0
        ) AS assigned_assets,

        COALESCE(
            SUM(status = 'Retired'), 0
        ) AS retired_assets

    FROM assets
")->fetch_assoc();

$statuses = array_unique(
    array_column($assets, "status")
);

sort($statuses);

$cards = [

    [
        "label" => "Total Equipment",
        "value" => $stats["total_assets"],
        "icon" => "pc-display",
        "color" => "primary",
        "description" => "Registered inventory"
    ],

    [
        "label" => "Available Equipment",
        "value" => $stats["available_assets"],
        "icon" => "box-seam",
        "color" => "success",
        "description" => "Ready for assignment"
    ],

    [
        "label" => "Assigned Equipment",
        "value" => $stats["assigned_assets"],
        "icon" => "person-workspace",
        "color" => "teal",
        "description" => "Currently in use"
    ],

    [
        "label" => "Retired Equipment",
        "value" => $stats["retired_assets"],
        "icon" => "archive",
        "color" => "secondary",
        "description" => "Removed from service"
    ]

];

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Equipment Management | AssetFlow</title>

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

        .assets-page {
            width: 100%;
            max-width: 100%;
            min-width: 0;
        }

        /* INVENTORY STATISTICS */

        .assets-stats-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 16px;
            margin-bottom: 24px;
        }

        .assets-stat-card {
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

        .assets-stat-content {
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            gap: 10px;
            min-width: 0;
        }

        .assets-stat-label {
            color: #64748b;
            font-size: 0.85rem;
            font-weight: 500;
            line-height: 1.4;
            overflow-wrap: anywhere;
        }

        .assets-stat-value {
            color: #0f172a;
            font-size: 2rem;
            font-weight: 700;
            line-height: 1;
            font-variant-numeric: tabular-nums;
        }

        .assets-stat-description {
            grid-column: 1 / -1;
            color: #64748b;
            font-size: 0.75rem;
            line-height: 1.4;
        }

        .assets-stat-icon {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 42px;
            height: 42px;
            border-radius: 11px;
            font-size: 1.15rem;
        }

        .assets-icon-primary {
            background: #eff6ff;
            color: #2563eb;
        }

        .assets-icon-success {
            background: #dcfce7;
            color: #15803d;
        }

        .assets-icon-teal {
            background: #ccfbf1;
            color: #0f766e;
        }

        .assets-icon-secondary {
            background: #f1f5f9;
            color: #475569;
        }

        /* EQUIPMENT DIRECTORY */

        .assets-directory {
            width: 100%;
            min-width: 0;
            max-width: 100%;
        }

        .assets-directory-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
        }

        .assets-filter-toolbar {
            display: flex;
            align-items: flex-end;
            flex-wrap: wrap;
            gap: 12px;
        }

        .assets-search-field {
            flex: 2 1 220px;
            min-width: 0;
        }

        .assets-filter-field {
            flex: 1 1 150px;
            min-width: 0;
        }

        .assets-clear-button {
            min-height: 42px;
        }

        .assets-table {
            width: 100%;
        }

        .assets-table td {
            vertical-align: middle;
            overflow-wrap: anywhere;
        }

        .asset-identity {
            display: flex;
            align-items: center;
            gap: 12px;
            min-width: 0;
        }

        .asset-icon {
            display: flex;
            align-items: center;
            justify-content: center;
            flex: 0 0 38px;
            width: 38px;
            height: 38px;
            border-radius: 10px;
            background: #eff6ff;
            color: #2563eb;
            font-size: 1rem;
        }

        .asset-identity-text {
            min-width: 0;
            overflow-wrap: anywhere;
        }

        .asset-type-text {
            color: #64748b;
            font-size: 0.8rem;
            overflow-wrap: anywhere;
        }

        .asset-actions {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 6px;
        }

        .asset-actions .btn {
            font-size: 0.75rem;
            white-space: nowrap;
        }

        .asset-protected {
            color: #64748b;
            font-size: 0.75rem;
        }

        .assets-directory [hidden] {
            display: none !important;
        }

        /* INFORMATION PANEL */

        .assets-information {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            padding: 16px;
            background: #eff6ff;
            border: 1px solid #dbeafe;
            border-radius: 12px;
            color: #475569;
            font-size: 0.85rem;
        }

        .assets-information > i {
            color: #2563eb;
            font-size: 1rem;
        }

        /* MANAGEMENT DIALOGS */

        .asset-management-modal .modal-content {
            border: 0;
            border-radius: 16px;
        }

        .asset-management-modal .modal-header {
            padding: 20px;
        }

        .asset-management-modal .modal-body {
            padding: 20px;
            overflow-y: auto;
        }

        .asset-management-modal .modal-footer {
            padding: 16px 20px;
        }

        .asset-management-modal .modal-content > form {
            display: flex;
            flex-direction: column;
            min-height: 0;
        }

        .modal-asset-summary {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 14px;
            margin-bottom: 20px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
        }

        .modal-asset-summary > div {
            min-width: 0;
            overflow-wrap: anywhere;
        }

        .modal-asset-summary .asset-icon {
            flex: 0 0 44px;
            width: 44px;
            height: 44px;
            font-size: 1.25rem;
        }

        .asset-detail-list {
            margin: 0;
        }

        .asset-detail-row {
            display: grid;
            grid-template-columns:
                minmax(0, 1fr) minmax(0, 1.15fr);
            gap: 12px;
            padding: 12px 0;
            border-bottom: 1px solid #e2e8f0;
        }

        .asset-detail-row:last-child {
            border-bottom: 0;
        }

        .asset-detail-row dt {
            color: #64748b;
            font-size: 0.85rem;
            font-weight: 500;
        }

        .asset-detail-row dd {
            margin: 0;
            min-width: 0;
            color: #0f172a;
            font-size: 0.85rem;
            font-weight: 500;
            overflow-wrap: anywhere;
        }

        .retirement-details {
            padding: 16px;
            margin-top: 20px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
        }

        .retirement-reason {
            color: #475569;
            font-size: 0.85rem;
            white-space: pre-wrap;
            overflow-wrap: anywhere;
        }

        /* TABLET */

        @media (max-width: 1199.98px) {

            .assets-stats-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 14px;
            }

            .assets-stat-card {
                min-height: 118px;
                padding: 16px;
            }
        }

        /* MOBILE */

        @media (max-width: 767.98px) {

            .assets-page,
            .assets-directory,
            .assets-directory .table-responsive {
                width: 100%;
                max-width: 100%;
                min-width: 0;
            }

            .assets-page .page-actions,
            .assets-page .page-actions .btn {
                width: 100%;
            }

            .assets-stats-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 10px;
                margin-bottom: 20px;
            }

            .assets-stat-card {
                grid-template-columns: minmax(0, 1fr) 30px;
                column-gap: 6px;
                row-gap: 8px;
                min-height: 116px;
                padding: 12px;
                border-radius: 12px;
            }

            .assets-stat-content {
                gap: 8px;
            }

            .assets-stat-label {
                font-size: 0.75rem;
            }

            .assets-stat-value {
                font-size: 1.65rem;
            }

            .assets-stat-description {
                font-size: 0.7rem;
            }

            .assets-stat-icon {
                width: 30px;
                height: 30px;
                border-radius: 8px;
                font-size: 0.9rem;
            }

            .assets-filter-toolbar {
                flex-direction: column;
                align-items: stretch;
            }

            .assets-search-field,
            .assets-filter-field {
                flex: 0 0 auto;
                width: 100%;
            }

            .assets-clear-button {
                width: 100%;
            }

            /* MOBILE EQUIPMENT RECORD CARDS */

            .assets-directory .table-responsive {
                position: relative;
                overflow: visible;
                padding: 12px;
            }

            .assets-table,
            .assets-table tbody {
                display: block;
                width: 100%;
                min-width: 0;
                max-width: 100%;
            }

            .assets-table > thead {
                position: absolute;
                top: 0;
                left: 0;
                width: 1px;
                height: 1px;
                max-width: 1px;
                overflow: hidden;
                clip-path: inset(50%);
            }

            .assets-table > thead > tr,
            .assets-table > thead > tr > th {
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

            .assets-table > tbody > tr {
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

            .assets-table > tbody > tr:last-child {
                margin-bottom: 0;
            }

            .assets-table > tbody > tr > td {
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

            .assets-table > tbody > tr > td::before {
                content: attr(data-label);
                color: #64748b;
                font-size: 0.75rem;
                font-weight: 600;
                text-align: left;
            }

            .assets-table > tbody > tr > td > div {
                min-width: 0;
                max-width: 100%;
                overflow-wrap: anywhere;
            }

            .assets-table > tbody > tr > td:last-child {
                border-bottom: 0;
            }

            .assets-table .identity-cell {
                display: block;
                text-align: left;
                padding-bottom: 14px;
            }

            .assets-table .identity-cell::before {
                display: none;
            }

            .assets-table .actions-cell {
                grid-template-columns: minmax(0, 1fr);
                text-align: left;
            }

            .asset-actions {
                gap: 8px;
            }

            .asset-actions .btn {
                flex: 1 1 auto;
                min-height: 36px;
            }

            .assets-page .badge {
                white-space: normal;
                overflow-wrap: anywhere;
            }

            .asset-protected {
                display: inline-flex;
                align-items: center;
                gap: 4px;
            }
        }

        @media (max-width: 359.98px) {

            .assets-stats-grid {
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

        <main class="app-content assets-page"
              id="mainContent">

            <!-- PAGE HEADING -->

            <div class="page-heading">

                <div class="page-heading-content">

                    <div class="small text-muted mb-2">
                        Administration Workspace
                    </div>

                    <h1 class="page-title">
                        Equipment Management
                    </h1>

                    <p class="page-description">
                        Register equipment, maintain inventory records
                        and monitor asset availability.
                    </p>

                </div>

                <div class="page-actions">

                    <button type="button"
                            class="btn btn-primary"
                            data-bs-toggle="modal"
                            data-bs-target="#createAssetModal">

                        <i class="bi bi-plus-circle me-2"
                           aria-hidden="true"></i>

                        Register Equipment

                    </button>

                </div>

            </div>

            <!-- OPERATION FEEDBACK -->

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

            <!-- INVENTORY OVERVIEW -->

            <h2 class="section-title mb-3">
                Inventory Overview
            </h2>

            <div class="assets-stats-grid">

                <?php foreach ($cards as $card): ?>

                    <div class="assets-stat-card">

                        <div class="assets-stat-content">

                            <div class="assets-stat-label">

                                <?= escapeHtml($card["label"]) ?>

                            </div>

                            <div class="assets-stat-value">

                                <?= (int) $card["value"] ?>

                            </div>

                        </div>

                        <div class="assets-stat-icon assets-icon-<?=
                            escapeHtml($card["color"])
                        ?>">

                            <i class="bi bi-<?=
                                escapeHtml($card["icon"])
                            ?>" aria-hidden="true"></i>

                        </div>

                        <div class="assets-stat-description">

                            <?= escapeHtml($card["description"]) ?>

                        </div>

                    </div>

                <?php endforeach; ?>

            </div>

            <!-- EQUIPMENT DIRECTORY -->

            <section class="card assets-directory mb-4">

                <div class="card-header assets-directory-header">

                    <div>

                        <h2 class="section-title mb-1">
                            Equipment Directory
                        </h2>

                        <p class="small text-muted mb-0">
                            Browse and manage registered equipment.
                        </p>

                    </div>

                    <span id="assetCount"
                          class="small text-muted"
                          aria-live="polite">

                        <?= count($assets) ?> assets

                    </span>

                </div>

                <!-- SEARCH AND FILTERS -->

                <div class="card-body">

                    <div class="assets-filter-toolbar">

                        <div class="assets-search-field">

                            <label for="assetSearch"
                                   class="form-label small">

                                Search Equipment

                            </label>

                            <div class="search-input-wrapper">

                                <i class="bi bi-search"
                                   aria-hidden="true"></i>

                                <input type="search"
                                       id="assetSearch"
                                       class="form-control"
                                       placeholder="Asset tag, type or ID">

                            </div>

                        </div>

                        <div class="assets-filter-field">

                            <label for="typeFilter"
                                   class="form-label small">

                                Equipment Type

                            </label>

                            <select id="typeFilter"
                                    class="form-select">

                                <option value="">
                                    All Types
                                </option>

                                <?php foreach ($equipmentTypes as $type): ?>

                                    <option value="<?= escapeHtml($type) ?>">

                                        <?= escapeHtml($type) ?>

                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>

                        <div class="assets-filter-field">

                            <label for="statusFilter"
                                   class="form-label small">

                                Equipment Status

                            </label>

                            <select id="statusFilter"
                                    class="form-select">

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

                        <button type="button"
                                id="clearAssetFilters"
                                class="btn btn-outline-secondary assets-clear-button">

                            <i class="bi bi-arrow-counterclockwise me-1"></i>

                            Clear Filters

                        </button>

                    </div>

                </div>

                <!-- EQUIPMENT TABLE -->

                <div class="table-responsive"
                     id="assetTableWrapper">

                    <table class="table table-hover align-middle assets-table mb-0">

                        <thead>

                            <tr>

                                <th scope="col">Equipment</th>
                                <th scope="col">ID</th>
                                <th scope="col">Status</th>
                                <th scope="col">Assignments</th>
                                <th scope="col">Actions</th>

                            </tr>

                        </thead>

                        <tbody>

                        <?php foreach ($assets as $asset): ?>

                            <?php

                            $id = (int) $asset["asset_id"];

                            $editable = canEditAsset($asset);

                            ?>

                            <tr class="asset-row"
                                data-id="<?= $id ?>"
                                data-tag="<?= escapeHtml($asset["asset_tag"]) ?>"
                                data-type="<?= escapeHtml($asset["asset_type"]) ?>"
                                data-status="<?= escapeHtml($asset["status"]) ?>">

                                <td class="identity-cell"
                                    data-label="Equipment">

                                    <div class="asset-identity">

                                        <div class="asset-icon"
                                             aria-hidden="true">

                                            <i class="bi bi-<?=
                                                escapeHtml(
                                                    equipmentIcon(
                                                        $asset["asset_type"]
                                                    )
                                                )
                                            ?>"></i>

                                        </div>

                                        <div class="asset-identity-text">

                                            <div class="fw-semibold">

                                                <?= escapeHtml($asset["asset_tag"]) ?>

                                            </div>

                                            <div class="asset-type-text">

                                                <?= escapeHtml($asset["asset_type"]) ?>

                                            </div>

                                        </div>

                                    </div>

                                </td>

                                <td data-label="Asset ID">

                                    <div class="fw-medium">
                                        #<?= $id ?>
                                    </div>

                                </td>

                                <td data-label="Status">

                                    <div>

                                        <span class="badge <?=
                                            assetStatusClass($asset["status"])
                                        ?>">

                                            <?= escapeHtml($asset["status"]) ?>

                                        </span>

                                    </div>

                                </td>

                                <td data-label="Assignments">

                                    <div>

                                        <div class="fw-semibold">

                                            <?= (int) $asset["assignment_count"] ?>

                                        </div>

                                        <?php if (
                                            (int) $asset["active_assignment_count"] > 0
                                        ): ?>

                                            <div class="small text-muted">

                                                <?= (int) $asset["active_assignment_count"] ?>

                                                active

                                            </div>

                                        <?php endif; ?>

                                    </div>

                                </td>

                                <td class="actions-cell"
                                    data-label="Actions">

                                    <div class="asset-actions">

                                        <button type="button"
                                                class="btn btn-outline-secondary btn-sm"
                                                data-bs-toggle="modal"
                                                data-bs-target="#viewAsset<?= $id ?>">

                                            <i class="bi bi-eye me-1"></i>

                                            View

                                        </button>

                                        <?php if ($editable): ?>

                                            <button type="button"
                                                    class="btn btn-outline-primary btn-sm"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#editAsset<?= $id ?>">

                                                <i class="bi bi-pencil me-1"></i>

                                                Edit

                                            </button>

                                        <?php else: ?>

                                            <span class="asset-protected">

                                                <i class="bi bi-lock me-1"></i>

                                                Protected

                                            </span>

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

                        <i class="bi bi-box-seam"></i>

                    </div>

                    <div class="fw-semibold mb-1">

                        No matching equipment found

                    </div>

                    <p class="small text-muted mb-0">

                        Try adjusting your search or clearing the filters.

                    </p>

                </div>

            </section>

            <!-- EQUIPMENT LIFECYCLE INFORMATION -->

            <div class="assets-information">

                <i class="bi bi-shield-check"
                   aria-hidden="true"></i>

                <div>

                    <div class="fw-semibold mb-1">

                        Equipment Lifecycle Protection

                    </div>

                    Assigned equipment, retired equipment and
                    equipment with assignment history are protected
                    from modification. Equipment assignments,
                    returns and retirement are managed by IT Staff.

                </div>

            </div>

        </main>

        <?php require __DIR__ . "/includes/footer.php"; ?>

    </div>

</div>

<!-- =====================================================
     REGISTER EQUIPMENT MODAL
====================================================== -->

<div class="modal fade asset-management-modal"
     id="createAssetModal"
     tabindex="-1"
     aria-labelledby="createAssetTitle"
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
                            id="createAssetTitle">

                            Register Equipment

                        </h5>

                        <p class="small text-muted mb-0 mt-1">

                            Add a new asset to the inventory.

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

                        <label for="createTag"
                               class="form-label">

                            Asset Tag

                        </label>

                        <input type="text"
                               id="createTag"
                               name="asset_tag"
                               class="form-control"
                               placeholder="IT-LAP-003"
                               maxlength="50"
                               pattern="[A-Za-z0-9_\-]+"
                               required>

                        <div class="form-text">

                            Enter a unique equipment identifier
                            using letters, numbers, hyphens
                            or underscores.

                        </div>

                    </div>

                    <div class="mb-3">

                        <label for="createType"
                               class="form-label">

                            Equipment Type

                        </label>

                        <select id="createType"
                                name="asset_type"
                                class="form-select"
                                required>

                            <option value="">

                                Select equipment type

                            </option>

                            <?php foreach ($equipmentTypes as $type): ?>

                                <option value="<?= escapeHtml($type) ?>">

                                    <?= escapeHtml($type) ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                    <div class="mb-3">

                        <label for="createStatus"
                               class="form-label">

                            Initial Status

                        </label>

                        <input type="text"
                               id="createStatus"
                               class="form-control"
                               value="Available"
                               readonly>

                    </div>

                    <div class="alert alert-info small mb-0">

                        <i class="bi bi-info-circle me-1"></i>

                        Newly registered equipment becomes
                        available for IT Staff to assign.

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

                        <i class="bi bi-plus-circle me-1"></i>

                        Register Equipment

                    </button>

                </div>

            </form>

        </div>

    </div>

</div>

<!-- =====================================================
     INDIVIDUAL EQUIPMENT MODALS
====================================================== -->

<?php foreach ($assets as $asset): ?>

    <?php

    $id = (int) $asset["asset_id"];

    $editable = canEditAsset($asset);

    ?>

    <!-- VIEW EQUIPMENT MODAL -->

    <div class="modal fade asset-management-modal"
         id="viewAsset<?= $id ?>"
         tabindex="-1"
         aria-labelledby="viewTitle<?= $id ?>"
         aria-hidden="true">

        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">

            <div class="modal-content">

                <div class="modal-header">

                    <h5 class="modal-title"
                        id="viewTitle<?= $id ?>">

                        Equipment Details

                    </h5>

                    <button type="button"
                            class="btn-close"
                            data-bs-dismiss="modal"
                            aria-label="Close">
                    </button>

                </div>

                <div class="modal-body">

                    <div class="modal-asset-summary">

                        <div class="asset-icon"
                             aria-hidden="true">

                            <i class="bi bi-<?=
                                escapeHtml(
                                    equipmentIcon(
                                        $asset["asset_type"]
                                    )
                                )
                            ?>"></i>

                        </div>

                        <div>

                            <div class="fw-semibold">

                                <?= escapeHtml($asset["asset_tag"]) ?>

                            </div>

                            <div class="small text-muted">

                                <?= escapeHtml($asset["asset_type"]) ?>

                            </div>

                        </div>

                    </div>

                    <h6 class="fw-semibold mb-2">

                        Inventory Information

                    </h6>

                    <dl class="asset-detail-list">

                        <div class="asset-detail-row">

                            <dt>Asset ID</dt>

                            <dd>#<?= $id ?></dd>

                        </div>

                        <div class="asset-detail-row">

                            <dt>Asset Tag</dt>

                            <dd>

                                <?= escapeHtml($asset["asset_tag"]) ?>

                            </dd>

                        </div>

                        <div class="asset-detail-row">

                            <dt>Equipment Type</dt>

                            <dd>

                                <?= escapeHtml($asset["asset_type"]) ?>

                            </dd>

                        </div>

                        <div class="asset-detail-row">

                            <dt>Current Status</dt>

                            <dd>

                                <span class="badge <?=
                                    assetStatusClass($asset["status"])
                                ?>">

                                    <?= escapeHtml($asset["status"]) ?>

                                </span>

                            </dd>

                        </div>

                        <div class="asset-detail-row">

                            <dt>Total Assignments</dt>

                            <dd>

                                <?= (int) $asset["assignment_count"] ?>

                            </dd>

                        </div>

                        <div class="asset-detail-row">

                            <dt>Active Assignments</dt>

                            <dd>

                                <?= (int) $asset["active_assignment_count"] ?>

                            </dd>

                        </div>

                    </dl>

                    <!-- RETIREMENT INFORMATION -->

                    <?php if ($asset["status"] === "Retired"): ?>

                        <div class="retirement-details">

                            <h6 class="fw-semibold mb-2">

                                <i class="bi bi-archive me-2"></i>

                                Retirement Information

                            </h6>

                            <dl class="asset-detail-list">

                                <div class="asset-detail-row">

                                    <dt>Retirement Date</dt>

                                    <dd>

                                        <?= escapeHtml(
                                            $asset["retired_date"] ?? "-"
                                        ) ?>

                                    </dd>

                                </div>

                                <div class="asset-detail-row">

                                    <dt>Retired By</dt>

                                    <dd>

                                        <?= escapeHtml(
                                            $asset["retired_by_name"]
                                            ?? "Unknown"
                                        ) ?>

                                    </dd>

                                </div>

                            </dl>

                            <div class="small fw-semibold mt-3 mb-2">

                                Retirement Reason

                            </div>

                            <div class="retirement-reason"><?= escapeHtml(
                                $asset["retirement_reason"] ?? "-"
                            ) ?></div>

                        </div>

                    <?php endif; ?>

                    <?php if (!$editable): ?>

                        <div class="alert alert-light border small mt-3 mb-0">

                            <i class="bi bi-lock me-1"></i>

                            This equipment record is protected
                            to preserve its lifecycle history.

                        </div>

                    <?php endif; ?>

                </div>

                <div class="modal-footer">

                    <button type="button"
                            class="btn btn-outline-secondary"
                            data-bs-dismiss="modal">

                        Close

                    </button>

                </div>

            </div>

        </div>

    </div>

    <!-- EDIT EQUIPMENT MODAL -->

    <?php if ($editable): ?>

        <div class="modal fade asset-management-modal"
             id="editAsset<?= $id ?>"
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
                               name="asset_id"
                               value="<?= $id ?>">

                        <div class="modal-header">

                            <h5 class="modal-title"
                                id="editTitle<?= $id ?>">

                                Edit Equipment

                            </h5>

                            <button type="button"
                                    class="btn-close"
                                    data-bs-dismiss="modal"
                                    aria-label="Close">
                            </button>

                        </div>

                        <div class="modal-body">

                            <div class="modal-asset-summary">

                                <div class="asset-icon"
                                     aria-hidden="true">

                                    <i class="bi bi-<?=
                                        escapeHtml(
                                            equipmentIcon(
                                                $asset["asset_type"]
                                            )
                                        )
                                    ?>"></i>

                                </div>

                                <div>

                                    <div class="fw-semibold">

                                        <?= escapeHtml($asset["asset_tag"]) ?>

                                    </div>

                                    <div class="small text-muted">

                                        Asset #<?= $id ?>

                                    </div>

                                </div>

                            </div>

                            <div class="mb-3">

                                <label for="editTag<?= $id ?>"
                                       class="form-label">

                                    Asset Tag

                                </label>

                                <input type="text"
                                       id="editTag<?= $id ?>"
                                       name="asset_tag"
                                       class="form-control"
                                       maxlength="50"
                                       pattern="[A-Za-z0-9_\-]+"
                                       value="<?= escapeHtml($asset["asset_tag"]) ?>"
                                       required>

                                <div class="form-text">

                                    The asset tag must remain unique.

                                </div>

                            </div>

                            <div class="mb-3">

                                <label for="editType<?= $id ?>"
                                       class="form-label">

                                    Equipment Type

                                </label>

                                <select id="editType<?= $id ?>"
                                        name="asset_type"
                                        class="form-select"
                                        required>

                                    <?php foreach ($equipmentTypes as $type): ?>

                                        <option value="<?= escapeHtml($type) ?>"
                                            <?= $asset["asset_type"] === $type
                                                ? "selected"
                                                : "" ?>>

                                            <?= escapeHtml($type) ?>

                                        </option>

                                    <?php endforeach; ?>

                                </select>

                            </div>

                            <div class="mb-3">

                                <label for="editStatus<?= $id ?>"
                                       class="form-label">

                                    Equipment Status

                                </label>

                                <input type="text"
                                       id="editStatus<?= $id ?>"
                                       class="form-control"
                                       value="<?= escapeHtml($asset["status"]) ?>"
                                       readonly>

                            </div>

                            <div class="alert alert-info small mb-0">

                                <i class="bi bi-info-circle me-1"></i>

                                Equipment status is managed
                                through IT Staff lifecycle operations.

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

    <?php endif; ?>

<?php endforeach; ?>

<!-- =====================================================
     SEARCH AND FILTER FUNCTIONALITY
====================================================== -->

<script>

document.addEventListener("DOMContentLoaded", function () {

    const searchInput =
        document.getElementById("assetSearch");

    const typeFilter =
        document.getElementById("typeFilter");

    const statusFilter =
        document.getElementById("statusFilter");

    const clearButton =
        document.getElementById("clearAssetFilters");

    const assetRows =
        document.querySelectorAll(".asset-row");

    const noResults =
        document.getElementById("noResults");

    const assetCount =
        document.getElementById("assetCount");

    const tableWrapper =
        document.getElementById("assetTableWrapper");

    function filterAssets() {

        const search =
            searchInput.value.toLowerCase().trim();

        const type = typeFilter.value;

        const status = statusFilter.value;

        let visibleCount = 0;

        assetRows.forEach(function (row) {

            const tag =
                row.dataset.tag.toLowerCase();

            const equipmentType =
                row.dataset.type.toLowerCase();

            const id =
                "#" + row.dataset.id;

            const matchesSearch =
                tag.includes(search) ||
                equipmentType.includes(search) ||
                id.includes(search);

            const matchesType =
                type === "" ||
                row.dataset.type === type;

            const matchesStatus =
                status === "" ||
                row.dataset.status === status;

            const visible =
                matchesSearch &&
                matchesType &&
                matchesStatus;

            row.hidden = !visible;

            if (visible) {
                visibleCount++;
            }

        });

        noResults.hidden = visibleCount !== 0;

        tableWrapper.hidden = visibleCount === 0;

        assetCount.textContent =
            visibleCount +
            " of " +
            assetRows.length +
            " assets";

    }

    searchInput.addEventListener(
        "input",
        filterAssets
    );

    typeFilter.addEventListener(
        "change",
        filterAssets
    );

    statusFilter.addEventListener(
        "change",
        filterAssets
    );

    clearButton.addEventListener("click", function () {

        searchInput.value = "";

        typeFilter.value = "";

        statusFilter.value = "";

        filterAssets();

    });

    filterAssets();

});

</script>

</body>

</html>