<?php

/* =========================================================
   ASSETFLOW
   Compact Request Details and Manager Approval
========================================================= */

require_once __DIR__ . "/config/auth.php";

$manager = requireRole("Manager");

$pageTitle = "Request Details";
$activePage = "manager_dashboard.php";


/* =========================================================
   01. VALIDATE REQUEST ID
========================================================= */

$request_id = filter_var(
    $_GET["id"] ?? null,
    FILTER_VALIDATE_INT,
    ["options" => ["min_range" => 1]]
);

if (!$request_id) {
    header("Location: manager_dashboard.php");
    exit;
}


/* =========================================================
   02. RETRIEVE REQUEST INFORMATION
========================================================= */

$stmt = $conn->prepare(
    "SELECT
        ar.request_id,
        ar.equipment_type,
        ar.priority,
        ar.justification,
        ar.status,
        ar.request_date,
        u.name AS employee_name,
        u.email AS employee_email
     FROM asset_requests ar
     JOIN users u
        ON ar.user_id = u.user_id
     WHERE ar.request_id = ?
     LIMIT 1"
);

$stmt->bind_param("i", $request_id);
$stmt->execute();

$request = $stmt->get_result()->fetch_assoc();

$stmt->close();

if (!$request) {
    header("Location: manager_dashboard.php");
    exit;
}


/* =========================================================
   03. DISPLAY CONFIGURATION
========================================================= */

$statusClasses = [
    "Pending" => "bg-warning",
    "Approved" => "bg-success",
    "Rejected" => "bg-danger"
];

$priorityClasses = [
    "High" => "bg-danger",
    "Normal" => "bg-primary",
    "Low" => "bg-secondary"
];

$statusClass =
    $statusClasses[$request["status"]] ?? "bg-secondary";

$priorityClass =
    $priorityClasses[$request["priority"]] ?? "bg-secondary";

$isPending = $request["status"] === "Pending";

$equipmentIcons = [
    "laptop" => "laptop",
    "desktop" => "pc-display",
    "desktop computer" => "pc-display",
    "monitor" => "display",
    "keyboard" => "keyboard",
    "mouse" => "mouse",
    "headset" => "headset"
];

$equipmentIcon = $equipmentIcons[
    strtolower(trim($request["equipment_type"]))
] ?? "box-seam";

$requestTimestamp = strtotime($request["request_date"]);

$formattedDate = $requestTimestamp !== false
    ? date("M j, Y", $requestTimestamp)
    : $request["request_date"];

$employeeInitials = "";

$nameParts = preg_split(
    "/\s+/u",
    trim($request["employee_name"])
);

foreach (array_slice($nameParts, 0, 2) as $part) {

    $employeeInitials .= mb_strtoupper(
        mb_substr($part, 0, 1)
    );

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

    <title>Request #<?php echo (int) $request_id; ?> | AssetFlow</title>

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

        /* =================================================
           COMPACT REQUEST REVIEW
        ================================================= */

        .request-review-page {
            width: 100%;
            min-width: 0;
        }

        .review-container {
            width: 100%;
            max-width: 1100px;
            min-width: 0;
            margin: 0 auto;
        }

        .review-back-link {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: var(--muted-color);
            font-size: 0.875rem;
            font-weight: 500;
            text-decoration: none;
            margin-bottom: 16px;
        }

        .review-back-link:hover {
            color: var(--primary-color);
        }

        .review-heading {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 20px;
        }

        .review-heading .page-title {
            margin-bottom: 4px;
        }

        .review-heading .page-description {
            margin-bottom: 0;
        }

        .review-card {
            width: 100%;
            min-width: 0;
            margin-bottom: 20px;
        }

        .review-card > .card-body {
            padding: 22px;
        }

        /* Equipment summary */

        .review-equipment {
            display: flex;
            align-items: center;
            gap: 14px;
            padding-bottom: 18px;
            border-bottom: 1px solid var(--border-color);
        }

        .review-equipment-icon {
            width: 48px;
            height: 48px;
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 12px;
            background: var(--primary-light);
            color: var(--primary-color);
            font-size: 1.4rem;
        }

        .review-equipment > div:last-child {
            min-width: 0;
            overflow-wrap: anywhere;
        }

        .review-equipment-title {
            font-size: 1.125rem;
            font-weight: 700;
            margin-bottom: 3px;
        }

        /* Request information */

        .review-information-grid {
            display: grid;
            grid-template-columns:
                repeat(4, minmax(0, 1fr));
            gap: 20px;
            padding: 20px 0;
        }

        .review-information-item {
            min-width: 0;
        }

        .review-label {
            color: var(--muted-color);
            font-size: 0.8125rem;
            font-weight: 500;
            margin-bottom: 7px;
        }

        .review-value {
            color: var(--text-color);
            font-weight: 600;
            font-size: 0.9rem;
            overflow-wrap: anywhere;
        }

        .review-employee {
            display: flex;
            align-items: center;
            gap: 9px;
        }

        .review-avatar {
            width: 32px;
            height: 32px;
            flex-shrink: 0;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            background: var(--primary-light);
            color: var(--primary-color);
            font-size: 0.75rem;
            font-weight: 700;
        }

        /* Business justification */

        .review-justification {
            padding-top: 18px;
            border-top: 1px solid var(--border-color);
        }

        .review-section-title {
            font-size: 1rem;
            font-weight: 650;
            margin-bottom: 10px;
        }

        .review-justification-content {
            background: var(--background-color);
            border: 1px solid var(--border-color);
            border-radius: 10px;
            padding: 16px;
            line-height: 1.65;
            font-size: 0.9rem;
            white-space: pre-wrap;
            overflow-wrap: anywhere;
        }

        /* Approval controls */

        .review-decision {
            margin-top: 20px;
            padding-top: 18px;
            border-top: 1px solid var(--border-color);
        }

        .review-decision-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
        }

        .review-decision-description {
            flex: 1;
            min-width: 0;
        }

        .review-decision-actions {
            display: flex;
            flex-shrink: 0;
            gap: 10px;
        }

        .review-decision-actions .btn {
            min-height: 42px;
            padding: 10px 18px;
            white-space: normal;
        }

        /* Tablet */

        @media (max-width: 1199.98px) {

            .review-information-grid {
                grid-template-columns:
                    repeat(2, minmax(0, 1fr));
                gap: 18px;
            }

            .review-decision-row {
                flex-wrap: wrap;
            }

        }

        /* Mobile */

        @media (max-width: 767.98px) {

            .review-container,
            .review-card {
                width: 100%;
                max-width: 100%;
                min-width: 0;
            }

            .review-card > .card-body {
                padding: 16px;
            }

            .review-heading {
                margin-bottom: 16px;
            }

            .review-heading .page-title {
                font-size: 1.5rem;
            }

            .review-heading .page-description {
                font-size: 0.8125rem;
            }

            .review-information-grid {
                grid-template-columns:
                    repeat(2, minmax(0, 1fr));
                gap: 18px 12px;
                padding: 18px 0;
            }

            .review-label {
                font-size: 0.75rem;
            }

            .review-value {
                font-size: 0.875rem;
            }

            .review-equipment-icon {
                width: 42px;
                height: 42px;
                font-size: 1.2rem;
            }

            .review-justification-content {
                padding: 14px;
            }

            .review-decision-row {
                flex-direction: column;
                align-items: stretch;
                gap: 14px;
            }

            .review-decision-actions {
                display: grid;
                grid-template-columns:
                    repeat(2, minmax(0, 1fr));
                width: 100%;
                gap: 10px;
            }

            .review-decision-actions .btn {
                width: 100%;
                min-width: 0;
                padding: 10px;
                font-size: 0.8125rem;
            }

        }

        @media (max-width: 359.98px) {

            .review-information-grid {
                grid-template-columns: minmax(0, 1fr);
            }

            .review-decision-actions {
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

        <main
            class="app-content request-review-page"
            id="mainContent"
        >

            <div class="review-container">

                <!-- =====================================
                     PAGE HEADING
                ====================================== -->

                <a
                    href="manager_dashboard.php#pending"
                    class="review-back-link"
                >

                    <i
                        class="bi bi-arrow-left"
                        aria-hidden="true"
                    ></i>

                    Back to Manager Dashboard

                </a>

                <div class="review-heading">

                    <div>

                        <h1 class="page-title">

                            Request #<?php echo (int) $request_id; ?>

                        </h1>

                        <p class="page-description">

                            Review employee equipment requirements
                            and make an approval decision.

                        </p>

                    </div>

                    <span class="badge <?php
                        echo escapeHtml($statusClass);
                    ?>">

                        <?php echo escapeHtml(
                            $request["status"]
                        ); ?>

                    </span>

                </div>


                <!-- =====================================
                     COMBINED REQUEST REVIEW CARD
                ====================================== -->

                <section
                    class="card review-card"
                    aria-labelledby="requestEquipmentTitle"
                >

                    <div class="card-body">

                        <!-- Equipment summary -->

                        <div class="review-equipment">

                            <div class="review-equipment-icon">

                                <i
                                    class="bi bi-<?php
                                        echo escapeHtml($equipmentIcon);
                                    ?>"
                                    aria-hidden="true"
                                ></i>

                            </div>

                            <div>

                                <h2
                                    class="review-equipment-title"
                                    id="requestEquipmentTitle"
                                >

                                    <?php echo escapeHtml(
                                        $request["equipment_type"]
                                    ); ?>

                                </h2>

                                <span class="small text-muted">

                                    Equipment acquisition request

                                </span>

                            </div>

                        </div>


                        <!-- Employee and request information -->

                        <div class="review-information-grid">

                            <div class="review-information-item">

                                <div class="review-label">

                                    Requested By

                                </div>

                                <div class="review-employee">

                                    <div
                                        class="review-avatar"
                                        aria-hidden="true"
                                    >

                                        <?php echo escapeHtml(
                                            $employeeInitials
                                        ); ?>

                                    </div>

                                    <div class="review-value">

                                        <?php echo escapeHtml(
                                            $request["employee_name"]
                                        ); ?>

                                    </div>

                                </div>

                            </div>


                            <div class="review-information-item">

                                <div class="review-label">

                                    Email Address

                                </div>

                                <div class="review-value">

                                    <?php echo escapeHtml(
                                        $request["employee_email"]
                                    ); ?>

                                </div>

                            </div>


                            <div class="review-information-item">

                                <div class="review-label">

                                    Priority

                                </div>

                                <span class="badge <?php
                                    echo escapeHtml($priorityClass);
                                ?>">

                                    <?php echo escapeHtml(
                                        $request["priority"]
                                    ); ?>

                                </span>

                            </div>


                            <div class="review-information-item">

                                <div class="review-label">

                                    Submitted Date

                                </div>

                                <div class="review-value">

                                    <i
                                        class="bi bi-calendar3
                                               text-muted me-1"
                                        aria-hidden="true"
                                    ></i>

                                    <?php echo escapeHtml(
                                        $formattedDate
                                    ); ?>

                                </div>

                            </div>

                        </div>


                        <!-- Business justification -->

                        <section
                            class="review-justification"
                            aria-labelledby="justificationTitle"
                        >

                            <h2
                                class="review-section-title"
                                id="justificationTitle"
                            >

                                Business Justification

                            </h2>

                            <div class="review-justification-content"><?php
                                echo escapeHtml(
                                    $request["justification"]
                                );
                            ?></div>

                        </section>


                        <!-- Approval decision -->

                        <section
                            class="review-decision"
                            aria-labelledby="decisionTitle"
                        >

                            <?php if ($isPending): ?>

                                <div class="review-decision-row">

                                    <div class="review-decision-description">

                                        <h2
                                            class="review-section-title mb-1"
                                            id="decisionTitle"
                                        >

                                            Approval Decision

                                        </h2>

                                        <p class="small text-muted mb-0">

                                            Approved requests proceed to
                                            IT Staff for equipment fulfillment.

                                        </p>

                                    </div>

                                    <div class="review-decision-actions">

                                        <button
                                            type="button"
                                            class="btn btn-success"
                                            data-bs-toggle="modal"
                                            data-bs-target="#approveModal"
                                        >

                                            <i
                                                class="bi bi-check-circle me-1"
                                                aria-hidden="true"
                                            ></i>

                                            Approve Request

                                        </button>

                                        <button
                                            type="button"
                                            class="btn btn-outline-danger"
                                            data-bs-toggle="modal"
                                            data-bs-target="#rejectModal"
                                        >

                                            <i
                                                class="bi bi-x-circle me-1"
                                                aria-hidden="true"
                                            ></i>

                                            Reject Request

                                        </button>

                                    </div>

                                </div>

                            <?php else: ?>

                                <h2
                                    class="review-section-title"
                                    id="decisionTitle"
                                >

                                    Approval Decision

                                </h2>

                                <div class="alert <?php
                                    echo $request["status"] === "Approved"
                                        ? "alert-success"
                                        : "alert-secondary";
                                ?> mb-0">

                                    <i
                                        class="bi bi-lock me-2"
                                        aria-hidden="true"
                                    ></i>

                                    This request has already been

                                    <strong><?php
                                        echo escapeHtml(
                                            strtolower($request["status"])
                                        );
                                    ?></strong>.

                                    The decision is finalized.

                                </div>

                            <?php endif; ?>

                        </section>

                    </div>

                </section>

            </div>

        </main>

        <?php require __DIR__ . "/includes/footer.php"; ?>

    </div>

</div>


<?php if ($isPending): ?>

    <!-- =================================================
         APPROVAL AND REJECTION CONFIRMATION MODALS
    ================================================== -->

    <?php

    $decisions = [

        [
            "id" => "approveModal",
            "title" => "Confirm Approval",
            "action" => "approve",
            "button" => "Confirm Approval",
            "color" => "success",
            "icon" => "check-circle",
            "description" =>
                "This request will be forwarded to IT Staff for equipment fulfillment."
        ],

        [
            "id" => "rejectModal",
            "title" => "Confirm Rejection",
            "action" => "reject",
            "button" => "Confirm Rejection",
            "color" => "danger",
            "icon" => "x-circle",
            "description" =>
                "The employee will see this request as rejected, and it will not proceed to equipment fulfillment."
        ]

    ];

    ?>

    <?php foreach ($decisions as $decision): ?>

        <div
            class="modal fade"
            id="<?php echo escapeHtml($decision["id"]); ?>"
            tabindex="-1"
            aria-labelledby="<?php
                echo escapeHtml($decision["id"] . "Title");
            ?>"
            aria-hidden="true"
        >

            <div class="modal-dialog modal-dialog-centered
                        modal-dialog-scrollable">

                <div class="modal-content">

                    <form
                        action="actions/update_request.php"
                        method="POST"
                    >

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?php echo escapeHtml(csrfToken()); ?>"
                        >

                        <input
                            type="hidden"
                            name="request_id"
                            value="<?php echo (int) $request_id; ?>"
                        >

                        <input
                            type="hidden"
                            name="action"
                            value="<?php
                                echo escapeHtml($decision["action"]);
                            ?>"
                        >

                        <div class="modal-header">

                            <h2
                                class="modal-title fs-5"
                                id="<?php
                                    echo escapeHtml(
                                        $decision["id"] . "Title"
                                    );
                                ?>"
                            >

                                <?php echo escapeHtml(
                                    $decision["title"]
                                ); ?>

                            </h2>

                            <button
                                type="button"
                                class="btn-close"
                                data-bs-dismiss="modal"
                                aria-label="Close"
                            ></button>

                        </div>

                        <div class="modal-body">

                            <p>

                                Are you sure you want to

                                <?php echo escapeHtml(
                                    $decision["action"]
                                ); ?>

                                Request #<?php echo (int) $request_id; ?>?

                            </p>

                            <div class="alert alert-<?php
                                echo escapeHtml($decision["color"]);
                            ?> mb-0">

                                <div class="mb-2">

                                    <strong>Equipment:</strong>

                                    <?php echo escapeHtml(
                                        $request["equipment_type"]
                                    ); ?>

                                </div>

                                <div>

                                    <strong>Employee:</strong>

                                    <?php echo escapeHtml(
                                        $request["employee_name"]
                                    ); ?>

                                </div>

                            </div>

                            <p class="small text-muted mt-3 mb-0">

                                <?php echo escapeHtml(
                                    $decision["description"]
                                ); ?>

                            </p>

                        </div>

                        <div class="modal-footer">

                            <button
                                type="button"
                                class="btn btn-outline-secondary"
                                data-bs-dismiss="modal"
                            >

                                Cancel

                            </button>

                            <button
                                type="submit"
                                class="btn btn-<?php
                                    echo escapeHtml($decision["color"]);
                                ?>"
                            >

                                <i
                                    class="bi bi-<?php
                                        echo escapeHtml($decision["icon"]);
                                    ?> me-1"
                                    aria-hidden="true"
                                ></i>

                                <?php echo escapeHtml(
                                    $decision["button"]
                                ); ?>

                            </button>

                        </div>

                    </form>

                </div>

            </div>

        </div>

    <?php endforeach; ?>

<?php endif; ?>

</body>

</html>