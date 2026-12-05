<?php

/* =========================================================
   ASSETFLOW
   Manager Dashboard
========================================================= */

require_once __DIR__ . "/config/auth.php";

$manager = requireRole("Manager");

$name = $manager["name"];

$pageTitle = "Dashboard";
$activePage = "manager_dashboard.php";


/* =========================================================
   01. RETRIEVE EMPLOYEE REQUESTS
========================================================= */

$sql = "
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
";

$result = $conn->query($sql);

$requests = $result->fetch_all(MYSQLI_ASSOC);


/* =========================================================
   02. DASHBOARD STATISTICS
========================================================= */

$totalRequests = count($requests);

$pendingRequests = 0;
$approvedRequests = 0;
$rejectedRequests = 0;

$pendingList = [];

foreach ($requests as $request) {

    switch ($request["status"]) {

        case "Pending":
            $pendingRequests++;
            $pendingList[] = $request;
            break;

        case "Approved":
            $approvedRequests++;
            break;

        case "Rejected":
            $rejectedRequests++;
            break;
    }
}


/* =========================================================
   03. DISPLAY HELPERS
========================================================= */

function managerStatusBadge($status) {

    $classes = [
        "Pending" => "bg-warning",
        "Approved" => "bg-success",
        "Rejected" => "bg-danger"
    ];

    $class = $classes[$status] ?? "bg-secondary";

    return '<span class="badge ' . $class . '">' .
        escapeHtml($status) .
        '</span>';
}


function managerPriorityBadge($priority) {

    $classes = [
        "High" => "bg-danger",
        "Normal" => "bg-primary",
        "Low" => "bg-secondary"
    ];

    $class = $classes[$priority] ?? "bg-secondary";

    return '<span class="badge ' . $class . '">' .
        escapeHtml($priority) .
        '</span>';
}


function managerFormatDate($date) {

    if (empty($date)) {
        return "—";
    }

    $timestamp = strtotime($date);

    return $timestamp !== false
        ? date("M j, Y", $timestamp)
        : $date;
}


function managerEquipmentIcon($type) {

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
   04. STATISTIC CARD CONFIGURATION
========================================================= */

$statistics = [

    [
        "label" => "Total Requests",
        "value" => $totalRequests,
        "icon" => "clipboard-data",
        "color" => "primary",
        "description" => "All employee requests"
    ],

    [
        "label" => "Pending Requests",
        "value" => $pendingRequests,
        "icon" => "clock-history",
        "color" => "warning",
        "description" => "Awaiting your review"
    ],

    [
        "label" => "Approved Requests",
        "value" => $approvedRequests,
        "icon" => "check-circle",
        "color" => "success",
        "description" => "Approved for fulfillment"
    ],

    [
        "label" => "Rejected Requests",
        "value" => $rejectedRequests,
        "icon" => "x-circle",
        "color" => "danger",
        "description" => "Requests not approved"
    ]

];

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Manager Dashboard | AssetFlow</title>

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

    <style>

        .manager-stats-grid {
            grid-template-columns:
                repeat(4, minmax(0, 1fr));
        }

        @media (max-width: 1199.98px) {

            .manager-stats-grid {
                grid-template-columns:
                    repeat(2, minmax(0, 1fr));
            }

        }

    </style>

</head>

<body>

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
                        Manager Workspace
                    </div>

                    <h1 class="page-title">
                        Manager Dashboard
                    </h1>

                    <p class="page-description">

                        Welcome back,
                        <?php echo escapeHtml($name); ?>.
                        Review employee equipment requests
                        and manage approval decisions.

                    </p>

                </div>

                <div class="page-actions">

                    <a
                        href="#pending"
                        class="btn btn-primary"
                    >

                        <i
                            class="bi bi-clipboard-check"
                            aria-hidden="true"
                        ></i>

                        Review Pending Requests

                    </a>

                </div>

            </div>


            <!-- =========================================
                 NOTIFICATIONS
            ========================================== -->


            <?php

$managerErrors = [

    "invalid_request" =>
        "The selected request is invalid.",

    "invalid_action" =>
        "The selected approval action is invalid.",

    "not_pending" =>
        "This request has already been reviewed or no longer exists.",

    "update_failed" =>
        "Unable to update the request. Please try again."

];

$errorCode = $_GET["error"] ?? "";

?>

<?php if (
    is_string($errorCode) &&
    isset($managerErrors[$errorCode])
): ?>

    <div
        class="alert alert-danger alert-dismissible fade show"
        role="alert"
    >

        <i
            class="bi bi-exclamation-circle me-2"
            aria-hidden="true"
        ></i>

        <?php echo escapeHtml(
            $managerErrors[$errorCode]
        ); ?>

        <button
            type="button"
            class="btn-close"
            data-bs-dismiss="alert"
            aria-label="Dismiss notification"
        ></button>

    </div>

<?php endif; ?>


            <?php if (isset($_GET["updated"])): ?>

                <div
                    class="alert alert-success
                           alert-dismissible fade show"
                    role="alert"
                >

                    <i
                        class="bi bi-check-circle me-2"
                        aria-hidden="true"
                    ></i>

                    Request status updated successfully.

                    <button
                        type="button"
                        class="btn-close"
                        data-bs-dismiss="alert"
                        aria-label="Dismiss notification"
                    ></button>

                </div>

            <?php endif; ?>


            <!-- =========================================
                 WORKSPACE OVERVIEW
            ========================================== -->

            <section
                class="mb-4"
                aria-labelledby="overviewTitle"
            >

                <div class="d-flex flex-wrap
                            justify-content-between
                            align-items-center gap-2 mb-3">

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

                <div class="stats-grid manager-stats-grid">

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

                                <div class="stat-icon stat-icon-<?php
                                    echo escapeHtml($stat["color"]);
                                ?>">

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
                 PENDING APPROVAL QUEUE
            ========================================== -->

            <section
                id="pending"
                class="card mb-4"
                aria-labelledby="pendingTitle"
            >

                <div class="card-header">

                    <div class="d-flex flex-wrap
                                justify-content-between
                                align-items-center gap-3">

                        <div>

                            <h2
                                id="pendingTitle"
                                class="section-title"
                            >
                                Pending Asset Requests
                            </h2>

                            <p class="small text-muted mb-0">

                                Review employee requests
                                awaiting an approval decision.

                            </p>

                        </div>

                        <span class="badge bg-warning">

                            <?php echo $pendingRequests; ?>
                            awaiting review

                        </span>

                    </div>

                </div>

                <?php if ($pendingRequests > 0): ?>

                    <div class="card-body">

                        <div class="alert alert-info mb-0">

                            <i
                                class="bi bi-info-circle me-2"
                                aria-hidden="true"
                            ></i>

                            Review each request's business
                            justification before approving
                            or rejecting it.

                        </div>

                    </div>

                <?php endif; ?>


                <div class="table-responsive">

                    <table class="table table-hover align-middle">

                        <thead>

                            <tr>

                                <th scope="col">Request ID</th>
                                <th scope="col">Employee</th>
                                <th scope="col">Equipment</th>
                                <th scope="col">Priority</th>
                                <th scope="col">Submitted</th>
                                <th scope="col">Actions</th>

                            </tr>

                        </thead>

                        <tbody>

                        <?php foreach ($pendingList as $request): ?>

                            <tr>

                                <td class="fw-semibold">

                                    #<?php echo (int)
                                        $request["request_id"]; ?>

                                </td>

                                <td>

                                    <div class="d-flex
                                                align-items-center gap-2">

                                        <i
                                            class="bi bi-person-circle
                                                   text-muted fs-5"
                                            aria-hidden="true"
                                        ></i>

                                        <span class="fw-semibold">

                                            <?php echo escapeHtml(
                                                $request["employee_name"]
                                            ); ?>

                                        </span>

                                    </div>

                                </td>

                                <td>

                                    <div class="d-flex
                                                align-items-center gap-2">

                                        <i
                                            class="bi bi-<?php
                                                echo managerEquipmentIcon(
                                                    $request["equipment_type"]
                                                );
                                            ?> text-muted fs-5"
                                            aria-hidden="true"
                                        ></i>

                                        <?php echo escapeHtml(
                                            $request["equipment_type"]
                                        ); ?>

                                    </div>

                                </td>

                                <td>

                                    <?php echo managerPriorityBadge(
                                        $request["priority"]
                                    ); ?>

                                </td>

                                <td class="text-nowrap">

                                    <?php echo escapeHtml(
                                        managerFormatDate(
                                            $request["request_date"]
                                        )
                                    ); ?>

                                </td>

                                <td>

                                    <div class="table-actions">

                                        <a
                                            href="request_details.php?id=<?php
                                                echo (int)
                                                    $request["request_id"];
                                            ?>"
                                            class="btn btn-primary btn-sm"
                                        >

                                            <i
                                                class="bi bi-clipboard-check"
                                                aria-hidden="true"
                                            ></i>

                                            Review Request

                                        </a>

                                    </div>

                                </td>

                            </tr>

                        <?php endforeach; ?>


                        <?php if (empty($pendingList)): ?>

                            <tr>

                                <td colspan="6">

                                    <div class="empty-state">

                                        <div class="empty-state-icon">

                                            <i
                                                class="bi bi-check2-circle"
                                                aria-hidden="true"
                                            ></i>

                                        </div>

                                        <h3 class="empty-state-title">

                                            You're all caught up

                                        </h3>

                                        <p class="empty-state-description mb-0">

                                            There are no pending asset
                                            requests awaiting your review.

                                        </p>

                                    </div>

                                </td>

                            </tr>

                        <?php endif; ?>

                        </tbody>

                    </table>

                </div>

                <div class="card-footer">

                    <p class="small text-muted mb-0">

                        <?php echo $pendingRequests; ?>
                        pending requests

                    </p>

                </div>

            </section>


            <!-- =========================================
                 COMPLETE REQUEST HISTORY
            ========================================== -->

            <section
                id="history"
                class="card mb-4"
                aria-labelledby="historyTitle"
            >

                <div class="card-header">

                    <div class="d-flex flex-wrap
                                justify-content-between
                                align-items-center gap-3">

                        <div>

                            <h2
                                id="historyTitle"
                                class="section-title"
                            >
                                All Asset Requests
                            </h2>

                            <p class="small text-muted mb-0">

                                Search employee requests and
                                review their approval status.

                            </p>

                        </div>

                        <span class="small text-muted">

                            <?php echo $totalRequests; ?>
                            total requests

                        </span>

                    </div>

                </div>


                <!-- Search and filters -->

                <div class="card-body">

                    <div
                        class="filter-toolbar"
                        id="managerRequestFilters"
                    >

                        <div class="filter-search">

                            <label
                                for="managerRequestSearch"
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
                                    id="managerRequestSearch"
                                    class="form-control"
                                    placeholder="Request ID, employee or equipment"
                                >

                            </div>

                        </div>

                        <div class="filter-field">

                            <label
                                for="managerStatusFilter"
                                class="form-label"
                            >
                                Approval Status
                            </label>

                            <select
                                id="managerStatusFilter"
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
                                for="managerPriorityFilter"
                                class="form-label"
                            >
                                Priority
                            </label>

                            <select
                                id="managerPriorityFilter"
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
                                data-clear-filters="managerRequestFilters"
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


                <!-- Request history table -->

                <div class="table-responsive">

                    <table class="table table-hover align-middle">

                        <thead>

                            <tr>

                                <th scope="col">Request ID</th>
                                <th scope="col">Employee</th>
                                <th scope="col">Equipment</th>
                                <th scope="col">Priority</th>
                                <th scope="col">Submitted</th>
                                <th scope="col">Approval</th>
                                <th scope="col">Actions</th>

                            </tr>

                        </thead>

                        <tbody>

                        <?php foreach ($requests as $request): ?>

                            <tr
                                class="manager-request-row"

                                data-id="<?php
                                    echo (int) $request["request_id"];
                                ?>"

                                data-employee="<?php
                                    echo escapeHtml(
                                        $request["employee_name"]
                                    );
                                ?>"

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

                                    #<?php echo (int)
                                        $request["request_id"]; ?>

                                </td>

                                <td>

                                    <div class="d-flex
                                                align-items-center gap-2">

                                        <i
                                            class="bi bi-person-circle
                                                   text-muted fs-5"
                                            aria-hidden="true"
                                        ></i>

                                        <span class="fw-semibold">

                                            <?php echo escapeHtml(
                                                $request["employee_name"]
                                            ); ?>

                                        </span>

                                    </div>

                                </td>

                                <td>

                                    <div class="d-flex
                                                align-items-center gap-2">

                                        <i
                                            class="bi bi-<?php
                                                echo managerEquipmentIcon(
                                                    $request["equipment_type"]
                                                );
                                            ?> text-muted fs-5"
                                            aria-hidden="true"
                                        ></i>

                                        <?php echo escapeHtml(
                                            $request["equipment_type"]
                                        ); ?>

                                    </div>

                                </td>

                                <td>

                                    <?php echo managerPriorityBadge(
                                        $request["priority"]
                                    ); ?>

                                </td>

                                <td class="text-nowrap">

                                    <?php echo escapeHtml(
                                        managerFormatDate(
                                            $request["request_date"]
                                        )
                                    ); ?>

                                </td>

                                <td>

                                    <?php echo managerStatusBadge(
                                        $request["status"]
                                    ); ?>

                                </td>

                                <td>

                                    <div class="table-actions">

                                        <?php if (
                                            $request["status"] === "Pending"
                                        ): ?>

                                            <a
                                                href="request_details.php?id=<?php
                                                    echo (int)
                                                        $request["request_id"];
                                                ?>"
                                                class="btn btn-primary btn-sm"
                                            >

                                                <i
                                                    class="bi bi-clipboard-check"
                                                    aria-hidden="true"
                                                ></i>

                                                Review

                                            </a>

                                        <?php else: ?>

                                            <span class="small text-muted">

                                                <i
                                                    class="bi bi-check2-circle me-1"
                                                    aria-hidden="true"
                                                ></i>

                                                Reviewed

                                            </span>

                                        <?php endif; ?>

                                    </div>

                                </td>

                            </tr>

                        <?php endforeach; ?>


                        <!-- Empty state -->

                        <tr
                            id="noManagerRequests"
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

                                            No asset requests yet

                                        </h3>

                                        <p class="empty-state-description mb-0">

                                            Employee requests will
                                            appear here when submitted.

                                        </p>

                                    <?php else: ?>

                                        <h3 class="empty-state-title">

                                            No matching requests

                                        </h3>

                                        <p class="empty-state-description mb-0">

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
                        id="managerRequestCount"
                        class="small text-muted mb-0"
                        aria-live="polite"
                    >

                        Showing <?php echo $totalRequests; ?>
                        of <?php echo $totalRequests; ?> requests

                    </p>

                </div>

            </section>

        </main>

        <?php require __DIR__ . "/includes/footer.php"; ?>

    </div>

</div>


<!-- =====================================================
     MANAGER REQUEST SEARCH AND FILTERING
====================================================== -->

<script>

document.addEventListener("DOMContentLoaded", function () {

    "use strict";

    const searchInput =
        document.getElementById("managerRequestSearch");

    const statusFilter =
        document.getElementById("managerStatusFilter");

    const priorityFilter =
        document.getElementById("managerPriorityFilter");

    const requestRows =
        document.querySelectorAll(".manager-request-row");

    const emptyState =
        document.getElementById("noManagerRequests");

    const requestCount =
        document.getElementById("managerRequestCount");


    function filterManagerRequests() {

        const search =
            searchInput.value.toLowerCase().trim();

        const status = statusFilter.value;

        const priority = priorityFilter.value;

        let visibleCount = 0;


        requestRows.forEach(function (row) {

            const requestId =
                "#" + row.dataset.id;

            const employee =
                row.dataset.employee.toLowerCase();

            const equipment =
                row.dataset.equipment.toLowerCase();

            const matchesSearch =
                requestId.includes(search) ||
                employee.includes(search) ||
                equipment.includes(search);

            const matchesStatus =
                status === "" ||
                row.dataset.status === status;

            const matchesPriority =
                priority === "" ||
                row.dataset.priority === priority;

            const visible =
                matchesSearch &&
                matchesStatus &&
                matchesPriority;

            row.classList.toggle("d-none", !visible);

            if (visible) {
                visibleCount++;
            }

        });


        emptyState.classList.toggle(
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


    searchInput.addEventListener(
        "input",
        filterManagerRequests
    );

    statusFilter.addEventListener(
        "change",
        filterManagerRequests
    );

    priorityFilter.addEventListener(
        "change",
        filterManagerRequests
    );

    filterManagerRequests();

});

</script>

</body>

</html>