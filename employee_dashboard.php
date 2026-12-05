<?php

/* =========================================================
   ASSETFLOW
   Employee Dashboard
========================================================= */

require_once __DIR__ . "/config/auth.php";

$employee = requireRole("Employee");

$user_id = (int) $employee["user_id"];
$name = $employee["name"];

$pageTitle = "Dashboard";
$activePage = "employee_dashboard.php";


/* =========================================================
   01. RETRIEVE EMPLOYEE REQUESTS
========================================================= */

$stmt = $conn->prepare("
    SELECT
        r.request_id,
        r.equipment_type,
        r.priority,
        r.justification,
        r.status,
        r.request_date,
        aa.assignment_status,
        a.asset_tag
    FROM asset_requests r
    LEFT JOIN asset_assignments aa
        ON r.request_id = aa.request_id
        AND aa.user_id = r.user_id
    LEFT JOIN assets a
        ON aa.asset_id = a.asset_id
    WHERE r.user_id = ?
    ORDER BY r.request_id DESC
");

$stmt->bind_param("i", $user_id);
$stmt->execute();

$requests = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$stmt->close();


/* =========================================================
   02. RETRIEVE EQUIPMENT ASSIGNMENTS
========================================================= */

$stmt = $conn->prepare("
    SELECT
        aa.assignment_id,
        aa.request_id,
        aa.assigned_date,
        aa.returned_date,
        aa.assignment_status,
        a.asset_tag,
        a.asset_type
    FROM asset_assignments aa
    JOIN assets a
        ON aa.asset_id = a.asset_id
    WHERE aa.user_id = ?
    ORDER BY aa.assignment_id DESC
");

$stmt->bind_param("i", $user_id);
$stmt->execute();

$assignments = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$stmt->close();


/* =========================================================
   03. DASHBOARD STATISTICS
========================================================= */

$totalRequests = count($requests);

$pendingRequests = 0;
$approvedRequests = 0;
$rejectedRequests = 0;

foreach ($requests as $request) {

    switch ($request["status"]) {

        case "Pending":
            $pendingRequests++;
            break;

        case "Approved":
            $approvedRequests++;
            break;

        case "Rejected":
            $rejectedRequests++;
            break;
    }
}

$activeAssignments = [];
$returnedAssignments = [];

foreach ($assignments as $assignment) {

    if ($assignment["assignment_status"] === "Active") {

        $activeAssignments[] = $assignment;

    } elseif (
        $assignment["assignment_status"] === "Returned"
    ) {

        $returnedAssignments[] = $assignment;
    }
}


/* =========================================================
   04. DISPLAY HELPERS
========================================================= */

function employeeStatusClass($status) {

    switch ($status) {

        case "Approved":
            return "bg-success";

        case "Pending":
        case "Awaiting Assignment":
            return "bg-warning";

        case "Rejected":
        case "High":
            return "bg-danger";

        case "Active":
        case "Assigned":
        case "Normal":
            return "bg-primary";

        default:
            return "bg-secondary";
    }
}


function employeeAssignmentStatus($request) {

    if ($request["assignment_status"] === "Active") {
        return "Assigned";
    }

    if ($request["assignment_status"] === "Returned") {
        return "Returned";
    }

    if ($request["status"] === "Approved") {
        return "Awaiting Assignment";
    }

    return "Not Assigned";
}


function employeeFormatDate($date) {

    if (empty($date)) {
        return "—";
    }

    $timestamp = strtotime($date);

    return $timestamp !== false
        ? date("M j, Y", $timestamp)
        : $date;
}


function employeeEquipmentIcon($type) {

    switch (strtolower(trim($type))) {

        case "laptop":
            return "laptop";

        case "desktop":
        case "desktop computer":
            return "pc-display";

        case "monitor":
            return "display";

        case "keyboard":
            return "keyboard";

        case "mouse":
            return "mouse";

        case "headset":
            return "headset";

        default:
            return "box-seam";
    }
}


/* =========================================================
   05. STATISTIC CARD CONFIGURATION
========================================================= */

$statistics = [

    [
        "label" => "Total Requests",
        "value" => $totalRequests,
        "icon" => "clipboard-data",
        "color" => "primary",
        "description" => "All submitted requests"
    ],

    [
        "label" => "Pending Requests",
        "value" => $pendingRequests,
        "icon" => "clock-history",
        "color" => "warning",
        "description" => "Awaiting manager review"
    ],

    [
        "label" => "Approved Requests",
        "value" => $approvedRequests,
        "icon" => "check-circle",
        "color" => "success",
        "description" => "Approved by management"
    ],

    [
        "label" => "Rejected Requests",
        "value" => $rejectedRequests,
        "icon" => "x-circle",
        "color" => "danger",
        "description" => "Requests not approved"
    ],

    [
        "label" => "Assigned Equipment",
        "value" => count($activeAssignments),
        "icon" => "pc-display",
        "color" => "teal",
        "description" => "Currently in your possession"
    ],

    [
        "label" => "Returned Equipment",
        "value" => count($returnedAssignments),
        "icon" => "arrow-return-left",
        "color" => "secondary",
        "description" => "Previously returned assets"
    ]

];


/* =========================================================
   06. NOTIFICATIONS
========================================================= */

$notifications = [];

if (($_GET["submitted"] ?? "") === "1") {

    $notifications[] = [
        "type" => "success",
        "icon" => "check-circle",
        "message" =>
            "Your asset request was submitted successfully."
    ];
}

if (($_GET["updated"] ?? "") === "1") {

    $notifications[] = [
        "type" => "success",
        "icon" => "check-circle",
        "message" =>
            "Your asset request was updated successfully."
    ];
}

if (($_GET["error"] ?? "") === "not_pending") {

    $notifications[] = [
        "type" => "warning",
        "icon" => "exclamation-circle",
        "message" =>
            "Only pending requests can be modified."
    ];
}

if (($_GET["error"] ?? "") === "not_found") {

    $notifications[] = [
        "type" => "danger",
        "icon" => "exclamation-circle",
        "message" =>
            "The requested record could not be accessed."
    ];
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Employee Dashboard | AssetFlow</title>

    <link
        rel="icon"
        type="image/svg+xml"
        href="assets/logo.svg"
    >

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css"
        rel="stylesheet"
    >

    <link rel="stylesheet" href="css/style.css">

</head>

<body>

<!-- =====================================================
     APPLICATION SHELL
====================================================== -->

<div class="app-shell">

    <?php require __DIR__ . "/includes/sidebar.php"; ?>

    <div class="app-main">

        <?php require __DIR__ . "/includes/header.php"; ?>

        <main class="app-content" id="mainContent">

            <!-- =========================================
                 PAGE HEADING
            ========================================== -->

            <div class="page-heading">

                <div class="page-heading-content">

                    <div class="small text-muted mb-2">

                        Employee Workspace

                    </div>

                    <h1 class="page-title">

                        Employee Dashboard

                    </h1>

                    <p class="page-description">

                        Welcome back,
                        <?php echo escapeHtml($name); ?>.
                        Manage your equipment requests and
                        assigned IT assets.

                    </p>

                </div>

                <div class="page-actions">

                    <a
                        href="new_request.php"
                        class="btn btn-primary"
                    >

                        <i
                            class="bi bi-plus-lg"
                            aria-hidden="true"
                        ></i>

                        New Asset Request

                    </a>

                </div>

            </div>


            <!-- =========================================
                 NOTIFICATIONS
            ========================================== -->

            <?php foreach ($notifications as $notice): ?>

                <div
                    class="alert alert-<?php
                        echo escapeHtml($notice["type"]);
                    ?> alert-dismissible fade show"
                    role="alert"
                >

                    <i
                        class="bi bi-<?php
                            echo escapeHtml($notice["icon"]);
                        ?> me-2"
                        aria-hidden="true"
                    ></i>

                    <?php echo escapeHtml(
                        $notice["message"]
                    ); ?>

                    <button
                        type="button"
                        class="btn-close"
                        data-bs-dismiss="alert"
                        aria-label="Dismiss notification"
                    ></button>

                </div>

            <?php endforeach; ?>


            <!-- =========================================
                 WORKSPACE OVERVIEW
            ========================================== -->

            <section
                class="mb-4"
                aria-labelledby="overviewTitle"
            >

                <div class="d-flex justify-content-between
                            align-items-center mb-3">

                    <h2
                        id="overviewTitle"
                        class="section-title mb-0"
                    >

                        Workspace Overview

                    </h2>

                    <span class="small text-muted">

                        <i
                            class="bi bi-calendar3 me-1"
                            aria-hidden="true"
                        ></i>

                        <?php echo date("M j, Y"); ?>

                    </span>

                </div>

                <div class="stats-grid">

                    <?php foreach ($statistics as $stat): ?>

                        <div class="stat-card">

                            <div class="stat-card-content">

                                <div>

                                    <div class="stat-label">

                                        <?php echo escapeHtml(
                                            $stat["label"]
                                        ); ?>

                                    </div>

                                    <div class="stat-value">

                                        <?php echo (int)
                                            $stat["value"]; ?>

                                    </div>

                                </div>

                                <div
                                    class="stat-icon
                                           stat-icon-<?php
                                        echo escapeHtml(
                                            $stat["color"]
                                        );
                                    ?>"
                                >

                                    <i
                                        class="bi bi-<?php
                                            echo escapeHtml(
                                                $stat["icon"]
                                            );
                                        ?>"
                                        aria-hidden="true"
                                    ></i>

                                </div>

                            </div>

                            <div class="stat-description">

                                <?php echo escapeHtml(
                                    $stat["description"]
                                ); ?>

                            </div>

                        </div>

                    <?php endforeach; ?>

                </div>

            </section>


            <!-- =========================================
                 MY ASSET REQUESTS
            ========================================== -->

            <section
                id="requests"
                class="card mb-4"
                aria-labelledby="requestsTitle"
            >

                <div class="card-header">

                    <div class="d-flex flex-wrap
                                justify-content-between
                                align-items-center gap-3">

                        <div>

                            <h2
                                id="requestsTitle"
                                class="section-title"
                            >

                                My Asset Requests

                            </h2>

                            <p class="small text-muted mb-0">

                                Track approval decisions and
                                equipment fulfillment.

                            </p>

                        </div>

                        <span class="small text-muted">

                            <?php echo $totalRequests; ?>
                            total requests

                        </span>

                    </div>

                </div>

                <div class="card-body">

                    <?php if ($pendingRequests > 0): ?>

                        <div class="alert alert-info">

                            <i
                                class="bi bi-info-circle me-2"
                                aria-hidden="true"
                            ></i>

                            You can edit pending requests
                            before they are reviewed by
                            a manager.

                        </div>

                    <?php endif; ?>


                    <!-- Search and filters -->

                    <div
                        class="filter-toolbar"
                        id="requestFilters"
                    >

                        <div class="filter-search">

                            <label
                                for="requestSearch"
                                class="form-label"
                            >

                                Search Requests

                            </label>

                            <div class="search-input-wrapper">

                                <i
                                    class="bi bi-search"
                                    aria-hidden="true"
                                ></i>

                                <input
                                    type="search"
                                    id="requestSearch"
                                    class="form-control"
                                    placeholder="Request ID or equipment"
                                >

                            </div>

                        </div>

                        <div class="filter-field">

                            <label
                                for="approvalFilter"
                                class="form-label"
                            >

                                Approval Status

                            </label>

                            <select
                                id="approvalFilter"
                                class="form-select"
                            >

                                <option value="">
                                    All Statuses
                                </option>

                                <option value="Pending">
                                    Pending
                                </option>

                                <option value="Approved">
                                    Approved
                                </option>

                                <option value="Rejected">
                                    Rejected
                                </option>

                            </select>

                        </div>

                        <div class="filter-field">

                            <label
                                for="priorityFilter"
                                class="form-label"
                            >

                                Priority

                            </label>

                            <select
                                id="priorityFilter"
                                class="form-select"
                            >

                                <option value="">
                                    All Priorities
                                </option>

                                <option value="Low">
                                    Low
                                </option>

                                <option value="Normal">
                                    Normal
                                </option>

                                <option value="High">
                                    High
                                </option>

                            </select>

                        </div>

                        <div class="filter-actions">

                            <button
                                type="button"
                                class="btn btn-outline-secondary
                                       clear-filters"
                                data-clear-filters="requestFilters"
                            >

                                <i
                                    class="bi bi-arrow-counterclockwise"
                                    aria-hidden="true"
                                ></i>

                                Clear Filters

                            </button>

                        </div>

                    </div>

                </div>


                <!-- Request table -->

                <div class="table-responsive">

                    <table class="table table-hover align-middle">

                        <thead>

                            <tr>

                                <th scope="col">Request ID</th>
                                <th scope="col">Equipment</th>
                                <th scope="col">Priority</th>
                                <th scope="col">Submitted</th>
                                <th scope="col">Approval</th>
                                <th scope="col">Assignment</th>
                                <th scope="col">Actions</th>

                            </tr>

                        </thead>

                        <tbody>

                        <?php foreach ($requests as $request): ?>

                            <?php

                            $requestId =
                                (int) $request["request_id"];

                            $assignmentStatus =
                                employeeAssignmentStatus($request);

                            $canEdit =
                                $request["status"] === "Pending";

                            ?>

                            <tr
                                class="request-row"
                                data-id="<?php echo $requestId; ?>"
                                data-equipment="<?php
                                    echo escapeHtml(
                                        $request["equipment_type"]
                                    );
                                ?>"
                                data-status="<?php
                                    echo escapeHtml(
                                        $request["status"]
                                    );
                                ?>"
                                data-priority="<?php
                                    echo escapeHtml(
                                        $request["priority"]
                                    );
                                ?>"
                            >

                                <td class="fw-semibold">

                                    #<?php echo $requestId; ?>

                                </td>

                                <td>

                                    <div class="d-flex
                                                align-items-center
                                                gap-2">

                                        <i
                                            class="bi bi-<?php
                                                echo employeeEquipmentIcon(
                                                    $request["equipment_type"]
                                                );
                                            ?> text-muted fs-5"
                                            aria-hidden="true"
                                        ></i>

                                        <span class="fw-semibold">

                                            <?php echo escapeHtml(
                                                $request["equipment_type"]
                                            ); ?>

                                        </span>

                                    </div>

                                </td>

                                <td>

                                    <span class="badge <?php
                                        echo employeeStatusClass(
                                            $request["priority"]
                                        );
                                    ?>">

                                        <?php echo escapeHtml(
                                            $request["priority"]
                                        ); ?>

                                    </span>

                                </td>

                                <td class="text-nowrap">

                                    <?php echo escapeHtml(
                                        employeeFormatDate(
                                            $request["request_date"]
                                        )
                                    ); ?>

                                </td>

                                <td>

                                    <span class="badge <?php
                                        echo employeeStatusClass(
                                            $request["status"]
                                        );
                                    ?>">

                                        <?php echo escapeHtml(
                                            $request["status"]
                                        ); ?>

                                    </span>

                                </td>

                                <td>

                                    <?php if (
                                        $assignmentStatus === "Not Assigned"
                                    ): ?>

                                        <span class="small text-muted">

                                            Not Assigned

                                        </span>

                                    <?php else: ?>

                                        <span class="badge <?php
                                            echo employeeStatusClass(
                                                $assignmentStatus
                                            );
                                        ?>">

                                            <?php echo escapeHtml(
                                                $assignmentStatus
                                            ); ?>

                                        </span>

                                    <?php endif; ?>

                                    <?php if (
                                        !empty($request["asset_tag"])
                                    ): ?>

                                        <div class="small text-muted mt-1">

                                            <?php echo escapeHtml(
                                                $request["asset_tag"]
                                            ); ?>

                                        </div>

                                    <?php endif; ?>

                                </td>

                                <td>

                                    <div class="table-actions">

                                        <button
                                            type="button"
                                            class="btn btn-outline-secondary
                                                   btn-sm"
                                            data-bs-toggle="modal"
                                            data-bs-target="#requestModal<?php
                                                echo $requestId;
                                            ?>"
                                            aria-label="View request <?php
                                                echo $requestId;
                                            ?>"
                                        >

                                            <i
                                                class="bi bi-eye"
                                                aria-hidden="true"
                                            ></i>

                                            View

                                        </button>

                                        <?php if ($canEdit): ?>

                                            <a
                                                href="new_request.php?id=<?php
                                                    echo $requestId;
                                                ?>"
                                                class="btn btn-outline-primary
                                                       btn-sm"
                                            >

                                                <i
                                                    class="bi bi-pencil-square"
                                                    aria-hidden="true"
                                                ></i>

                                                Edit

                                            </a>

                                        <?php else: ?>

                                            <span
                                                class="small text-muted"
                                                title="Reviewed requests cannot be edited"
                                            >

                                                <i
                                                    class="bi bi-lock me-1"
                                                    aria-hidden="true"
                                                ></i>

                                                Protected

                                            </span>

                                        <?php endif; ?>

                                    </div>

                                </td>

                            </tr>

                        <?php endforeach; ?>


                        <!-- Empty state -->

                        <tr
                            id="noRequests"
                            class="<?php
                                echo empty($requests)
                                    ? ""
                                    : "d-none";
                            ?>"
                        >

                            <td colspan="7">

                                <div class="empty-state">

                                    <div class="empty-state-icon">

                                        <i
                                            class="bi bi-clipboard"
                                            aria-hidden="true"
                                        ></i>

                                    </div>

                                    <?php if (empty($requests)): ?>

                                        <h3 class="empty-state-title">

                                            No requests yet

                                        </h3>

                                        <p class="empty-state-description">

                                            Submit an equipment request
                                            to get started.

                                        </p>

                                        <a
                                            href="new_request.php"
                                            class="btn btn-primary btn-sm"
                                        >

                                            <i
                                                class="bi bi-plus-lg"
                                                aria-hidden="true"
                                            ></i>

                                            Create Request

                                        </a>

                                    <?php else: ?>

                                        <h3 class="empty-state-title">

                                            No matching requests

                                        </h3>

                                        <p class="empty-state-description">

                                            Try changing your search
                                            or clearing the filters.

                                        </p>

                                    <?php endif; ?>

                                </div>

                            </td>

                        </tr>

                        </tbody>

                    </table>

                </div>

                <div class="card-footer">

                    <p
                        id="requestCount"
                        class="small text-muted mb-0"
                        aria-live="polite"
                    >

                        Showing <?php echo $totalRequests; ?>
                        of <?php echo $totalRequests; ?> requests

                    </p>

                </div>

            </section>


            <!-- =========================================
                 ASSIGNED EQUIPMENT
            ========================================== -->

            <section
                id="equipment"
                class="card mb-4"
                aria-labelledby="equipmentTitle"
            >

                <div class="card-header">

                    <div class="d-flex justify-content-between
                                align-items-center gap-3">

                        <div>

                            <h2
                                id="equipmentTitle"
                                class="section-title"
                            >

                                My Assigned Equipment

                            </h2>

                            <p class="small text-muted mb-0">

                                Equipment currently assigned
                                to your account.

                            </p>

                        </div>

                        <span class="small text-muted">

                            <?php echo count($activeAssignments); ?>
                            active

                        </span>

                    </div>

                </div>

                <div class="table-responsive">

                    <table class="table table-hover align-middle">

                        <thead>

                            <tr>

                                <th scope="col">Asset Tag</th>
                                <th scope="col">Equipment</th>
                                <th scope="col">Request</th>
                                <th scope="col">Assigned Date</th>
                                <th scope="col">Status</th>

                            </tr>

                        </thead>

                        <tbody>

                        <?php foreach (
                            $activeAssignments as $assignment
                        ): ?>

                            <tr>

                                <td class="fw-semibold">

                                    <?php echo escapeHtml(
                                        $assignment["asset_tag"]
                                    ); ?>

                                </td>

                                <td>

                                    <i
                                        class="bi bi-<?php
                                            echo employeeEquipmentIcon(
                                                $assignment["asset_type"]
                                            );
                                        ?> text-muted me-2"
                                        aria-hidden="true"
                                    ></i>

                                    <?php echo escapeHtml(
                                        $assignment["asset_type"]
                                    ); ?>

                                </td>

                                <td>

                                    <?php echo
                                        $assignment["request_id"] !== null
                                            ? "#" . (int)
                                                $assignment["request_id"]
                                            : "—";
                                    ?>

                                </td>

                                <td>

                                    <?php echo escapeHtml(
                                        employeeFormatDate(
                                            $assignment["assigned_date"]
                                        )
                                    ); ?>

                                </td>

                                <td>

                                    <span class="badge bg-primary">

                                        Assigned

                                    </span>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                        <?php if (empty($activeAssignments)): ?>

                            <tr>

                                <td colspan="5">

                                    <div class="empty-state">

                                        <div class="empty-state-icon">

                                            <i
                                                class="bi bi-pc-display"
                                                aria-hidden="true"
                                            ></i>

                                        </div>

                                        <h3 class="empty-state-title">

                                            No assigned equipment

                                        </h3>

                                        <p class="empty-state-description mb-0">

                                            Equipment assigned by IT Staff
                                            will appear here.

                                        </p>

                                    </div>

                                </td>

                            </tr>

                        <?php endif; ?>

                        </tbody>

                    </table>

                </div>

                <div class="card-footer">

                    <div class="small text-muted">

                        <i
                            class="bi bi-info-circle me-2"
                            aria-hidden="true"
                        ></i>

                        Contact IT Staff to arrange equipment
                        returns or report equipment-related issues.

                    </div>

                </div>

            </section>


            <!-- =========================================
                 EQUIPMENT RETURN HISTORY
            ========================================== -->

            <section
                id="returns"
                class="card mb-4"
                aria-labelledby="returnsTitle"
            >

                <div class="card-header">

                    <div class="d-flex justify-content-between
                                align-items-center gap-3">

                        <div>

                            <h2
                                id="returnsTitle"
                                class="section-title"
                            >

                                Equipment Return History

                            </h2>

                            <p class="small text-muted mb-0">

                                Review equipment previously
                                returned to IT Staff.

                            </p>

                        </div>

                        <span class="small text-muted">

                            <?php echo count($returnedAssignments); ?>
                            returned

                        </span>

                    </div>

                </div>

                <div class="table-responsive">

                    <table class="table table-hover align-middle">

                        <thead>

                            <tr>

                                <th scope="col">Asset Tag</th>
                                <th scope="col">Equipment</th>
                                <th scope="col">Assigned Date</th>
                                <th scope="col">Returned Date</th>
                                <th scope="col">Status</th>

                            </tr>

                        </thead>

                        <tbody>

                        <?php foreach (
                            $returnedAssignments as $assignment
                        ): ?>

                            <tr>

                                <td class="fw-semibold">

                                    <?php echo escapeHtml(
                                        $assignment["asset_tag"]
                                    ); ?>

                                </td>

                                <td>

                                    <i
                                        class="bi bi-<?php
                                            echo employeeEquipmentIcon(
                                                $assignment["asset_type"]
                                            );
                                        ?> text-muted me-2"
                                        aria-hidden="true"
                                    ></i>

                                    <?php echo escapeHtml(
                                        $assignment["asset_type"]
                                    ); ?>

                                </td>

                                <td>

                                    <?php echo escapeHtml(
                                        employeeFormatDate(
                                            $assignment["assigned_date"]
                                        )
                                    ); ?>

                                </td>

                                <td>

                                    <?php echo escapeHtml(
                                        employeeFormatDate(
                                            $assignment["returned_date"]
                                        )
                                    ); ?>

                                </td>

                                <td>

                                    <span class="badge bg-secondary">

                                        Returned

                                    </span>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                        <?php if (empty($returnedAssignments)): ?>

                            <tr>

                                <td colspan="5">

                                    <div class="empty-state">

                                        <div class="empty-state-icon">

                                            <i
                                                class="bi bi-clock-history"
                                                aria-hidden="true"
                                            ></i>

                                        </div>

                                        <h3 class="empty-state-title">

                                            No return history

                                        </h3>

                                        <p class="empty-state-description mb-0">

                                            Previously returned equipment
                                            will appear here.

                                        </p>

                                    </div>

                                </td>

                            </tr>

                        <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            </section>

        </main>

        <?php require __DIR__ . "/includes/footer.php"; ?>

    </div>

</div>


<!-- =====================================================
     REQUEST DETAILS MODALS
====================================================== -->

<?php foreach ($requests as $request): ?>

    <?php

    $requestId = (int) $request["request_id"];

    $assignmentStatus =
        employeeAssignmentStatus($request);

    $canEdit = $request["status"] === "Pending";

    ?>

    <div
        class="modal fade"
        id="requestModal<?php echo $requestId; ?>"
        tabindex="-1"
        aria-labelledby="requestTitle<?php echo $requestId; ?>"
        aria-hidden="true"
    >

        <div class="modal-dialog modal-dialog-centered
                    modal-dialog-scrollable">

            <div class="modal-content">

                <div class="modal-header">

                    <div>

                        <h2
                            class="modal-title"
                            id="requestTitle<?php echo $requestId; ?>"
                        >

                            Request #<?php echo $requestId; ?>

                        </h2>

                        <div class="small text-muted mt-1">

                            Asset request details

                        </div>

                    </div>

                    <button
                        type="button"
                        class="btn-close"
                        data-bs-dismiss="modal"
                        aria-label="Close"
                    ></button>

                </div>

                <div class="modal-body">

                    <dl class="row gy-2">

                        <dt class="col-5">

                            Equipment

                        </dt>

                        <dd class="col-7">

                            <?php echo escapeHtml(
                                $request["equipment_type"]
                            ); ?>

                        </dd>

                        <dt class="col-5">

                            Priority

                        </dt>

                        <dd class="col-7">

                            <span class="badge <?php
                                echo employeeStatusClass(
                                    $request["priority"]
                                );
                            ?>">

                                <?php echo escapeHtml(
                                    $request["priority"]
                                ); ?>

                            </span>

                        </dd>

                        <dt class="col-5">

                            Request Date

                        </dt>

                        <dd class="col-7">

                            <?php echo escapeHtml(
                                employeeFormatDate(
                                    $request["request_date"]
                                )
                            ); ?>

                        </dd>

                        <dt class="col-5">

                            Approval Status

                        </dt>

                        <dd class="col-7">

                            <span class="badge <?php
                                echo employeeStatusClass(
                                    $request["status"]
                                );
                            ?>">

                                <?php echo escapeHtml(
                                    $request["status"]
                                ); ?>

                            </span>

                        </dd>

                        <dt class="col-5">

                            Assignment

                        </dt>

                        <dd class="col-7">

                            <span class="badge <?php
                                echo employeeStatusClass(
                                    $assignmentStatus
                                );
                            ?>">

                                <?php echo escapeHtml(
                                    $assignmentStatus
                                ); ?>

                            </span>

                        </dd>

                        <dt class="col-5">

                            Asset Tag

                        </dt>

                        <dd class="col-7">

                            <?php echo escapeHtml(
                                $request["asset_tag"] ?? "—"
                            ); ?>

                        </dd>

                    </dl>

                    <hr>

                    <h3 class="section-title mb-3">

                        Business Justification

                    </h3>

                    <div class="border rounded-3 bg-light
                                p-3 text-break">

                        <?php echo nl2br(
                            escapeHtml(
                                $request["justification"]
                            )
                        ); ?>

                    </div>

                    <?php if ($canEdit): ?>

                        <div class="alert alert-info mt-3 mb-0">

                            <i
                                class="bi bi-info-circle me-1"
                                aria-hidden="true"
                            ></i>

                            This request is awaiting manager
                            review. You may still modify its
                            equipment type, priority and
                            business justification.

                        </div>

                    <?php else: ?>

                        <div class="alert alert-light mt-3 mb-0">

                            <i
                                class="bi bi-lock me-1"
                                aria-hidden="true"
                            ></i>

                            Reviewed requests are protected
                            from modification.

                        </div>

                    <?php endif; ?>

                </div>

                <div class="modal-footer">

                    <button
                        type="button"
                        class="btn btn-outline-secondary"
                        data-bs-dismiss="modal"
                    >

                        Close

                    </button>

                    <?php if ($canEdit): ?>

                        <a
                            href="new_request.php?id=<?php
                                echo $requestId;
                            ?>"
                            class="btn btn-primary"
                        >

                            <i
                                class="bi bi-pencil-square"
                                aria-hidden="true"
                            ></i>

                            Edit Request

                        </a>

                    <?php endif; ?>

                </div>

            </div>

        </div>

    </div>

<?php endforeach; ?>


<!-- =====================================================
     REQUEST SEARCH AND FILTERING
====================================================== -->

<script>

document.addEventListener("DOMContentLoaded", function () {

    "use strict";

    const requestSearch =
        document.getElementById("requestSearch");

    const approvalFilter =
        document.getElementById("approvalFilter");

    const priorityFilter =
        document.getElementById("priorityFilter");

    const requestRows =
        document.querySelectorAll(".request-row");

    const noRequests =
        document.getElementById("noRequests");

    const requestCount =
        document.getElementById("requestCount");


    function filterRequests() {

        const search =
            requestSearch.value.toLowerCase().trim();

        const approval = approvalFilter.value;

        const priority = priorityFilter.value;

        let visibleCount = 0;


        requestRows.forEach(function (row) {

            const id = "#" + row.dataset.id;

            const equipment =
                row.dataset.equipment.toLowerCase();

            const matchesSearch =
                id.includes(search) ||
                equipment.includes(search);

            const matchesApproval =
                approval === "" ||
                row.dataset.status === approval;

            const matchesPriority =
                priority === "" ||
                row.dataset.priority === priority;

            const visible =
                matchesSearch &&
                matchesApproval &&
                matchesPriority;

            row.classList.toggle("d-none", !visible);

            if (visible) {

                visibleCount++;

            }

        });


        noRequests.classList.toggle(
            "d-none",
            visibleCount !== 0
        );


        requestCount.textContent =
            "Showing " +
            visibleCount +
            " of " +
            requestRows.length +
            " requests";

    }


    requestSearch.addEventListener(
        "input",
        filterRequests
    );

    approvalFilter.addEventListener(
        "change",
        filterRequests
    );

    priorityFilter.addEventListener(
        "change",
        filterRequests
    );


    filterRequests();

});

</script>

</body>
