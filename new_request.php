<?php

require_once __DIR__ . "/config/auth.php";

/* =========================================================
   AUTHENTICATION AND PAGE CONFIGURATION
========================================================= */

$employee = requireRole("Employee");

$name = $employee["name"];
$userId = (int) $employee["user_id"];
$activePage = "new_request.php";

/* REQUEST SECURITY TOKEN */

if (empty($_SESSION["request_csrf_token"])) {
    $_SESSION["request_csrf_token"] =
        bin2hex(random_bytes(32));
}

/* ALLOWED EQUIPMENT TYPES */

$equipmentTypes = [
    "Laptop",
    "Desktop Computer",
    "Monitor",
    "Keyboard",
    "Mouse",
    "Headset",
    "Other"
];

/* ALLOWED PRIORITIES */

$priorities = [
    "Low",
    "Normal",
    "High"
];

/* DEFAULT FORM VALUES */

$isEditing = false;
$requestId = 0;
$equipmentType = "";
$priority = "Normal";
$justification = "";

/* =========================================================
   RETRIEVE EXISTING REQUEST FOR EDITING
========================================================= */

if (isset($_GET["id"])) {

    $requestId = filter_var(
        $_GET["id"],
        FILTER_VALIDATE_INT,
        ["options" => ["min_range" => 1]]
    );

    if (!$requestId) {
        header("Location: employee_dashboard.php");
        exit;
    }

    $stmt = $conn->prepare("
        SELECT
            request_id,
            equipment_type,
            priority,
            justification
        FROM asset_requests
        WHERE request_id = ?
        AND user_id = ?
        AND status = 'Pending'
    ");

    $stmt->bind_param("ii", $requestId, $userId);
    $stmt->execute();

    $request = $stmt->get_result()->fetch_assoc();

    $stmt->close();

    if (!$request) {

        http_response_code(403);

        exit(
            "This request is unavailable or cannot be edited."
        );
    }

    $isEditing = true;

    $equipmentType = $request["equipment_type"];
    $priority = $request["priority"];
    $justification = $request["justification"];
}

/* =========================================================
   FORM CONFIGURATION
========================================================= */

$pageTitle = $isEditing
    ? "Edit Asset Request"
    : "New Asset Request";

$formAction = $isEditing
    ? "actions/edit_request.php"
    : "actions/create_request.php";

$submitLabel = $isEditing
    ? "Save Changes"
    : "Submit Request";

/* CONTROLLED ERROR MESSAGES */

$errorMessages = [

    "invalid" =>
        "Please complete all fields using valid information.",

    "csrf" =>
        "Your security token has expired. Please try again.",

    "database" =>
        "The request could not be saved. Please try again."

];

$error = $_GET["error"] ?? "";

$errorMessage = is_string($error)
    ? ($errorMessages[$error] ?? "")
    : "";

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title><?= escapeHtml($pageTitle) ?> | AssetFlow</title>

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

        .request-page {
            width: 100%;
            min-width: 0;
            max-width: 100%;
        }

        .request-layout {
            display: grid;
            grid-template-columns:
                minmax(0, 1fr) minmax(260px, 320px);
            align-items: start;
            gap: 24px;
        }

        .request-layout > * {
            min-width: 0;
        }

        /* REQUEST FORM */

        .request-form-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
            overflow: hidden;
        }

        .request-form-header {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 20px 24px;
            border-bottom: 1px solid #e2e8f0;
        }

        .request-heading-icon {
            display: flex;
            align-items: center;
            justify-content: center;
            flex: 0 0 44px;
            width: 44px;
            height: 44px;
            border-radius: 12px;
            background: #eff6ff;
            color: #2563eb;
            font-size: 1.2rem;
        }

        .request-form-body {
            padding: 24px;
        }

        .request-field-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 20px;
        }

        .request-field {
            min-width: 0;
            margin-bottom: 22px;
        }

        .request-field .form-label {
            color: #334155;
            font-size: 0.875rem;
            font-weight: 600;
            margin-bottom: 8px;
        }

        .request-field .form-control,
        .request-field .form-select {
            width: 100%;
            min-width: 0;
            min-height: 44px;
        }

        .request-field .form-text {
            color: #64748b;
            font-size: 0.78rem;
            line-height: 1.5;
        }

        .required-indicator {
            color: #dc2626;
            margin-left: 2px;
        }

        .request-justification {
            min-height: 150px;
            resize: vertical;
            line-height: 1.6;
        }

        .justification-footer {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 6px 12px;
            margin-top: 6px;
        }

        .character-counter {
            color: #64748b;
            font-size: 0.75rem;
            font-variant-numeric: tabular-nums;
            white-space: nowrap;
        }

        .character-counter.near-limit {
            color: #b45309;
        }

        .character-counter.at-limit {
            color: #b91c1c;
        }

        /* PRIORITY GUIDANCE */

        .priority-description {
            display: flex;
            align-items: flex-start;
            gap: 7px;
            margin-top: 8px;
            color: #64748b;
            font-size: 0.78rem;
            line-height: 1.5;
        }

        .priority-description i {
            color: #2563eb;
        }

        .priority-description.high-priority {
            color: #b45309;
        }

        .priority-description.high-priority i {
            color: #b45309;
        }

        /* REQUEST INFORMATION */

        .request-notice {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            padding: 14px;
            background: #eff6ff;
            border: 1px solid #dbeafe;
            border-radius: 10px;
            color: #475569;
            font-size: 0.82rem;
            line-height: 1.6;
        }

        .request-notice > i {
            flex-shrink: 0;
            color: #2563eb;
            font-size: 1rem;
        }

        .request-notice-title {
            color: #1e40af;
            font-weight: 600;
            margin-bottom: 3px;
        }

        .request-form-footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
            padding: 18px 24px;
            background: #f8fafc;
            border-top: 1px solid #e2e8f0;
        }

        .request-form-actions {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .request-form-actions .btn {
            min-height: 42px;
        }

        /* WORKFLOW SIDEBAR */

        .request-sidebar {
            display: flex;
            flex-direction: column;
            gap: 18px;
        }

        .request-guide-card {
            padding: 20px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
        }

        .request-guide-title {
            display: flex;
            align-items: center;
            gap: 9px;
            color: #0f172a;
            font-size: 0.95rem;
            font-weight: 600;
            margin-bottom: 6px;
        }

        .request-guide-title i {
            color: #2563eb;
        }

        .request-guide-description {
            color: #64748b;
            font-size: 0.8rem;
            line-height: 1.5;
            margin-bottom: 20px;
        }

        /* APPROVAL WORKFLOW */

        .request-workflow {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .workflow-step {
            position: relative;
            display: flex;
            align-items: flex-start;
            gap: 12px;
            padding-bottom: 22px;
        }

        .workflow-step:last-child {
            padding-bottom: 0;
        }

        .workflow-step:not(:last-child)::after {
            content: "";
            position: absolute;
            top: 36px;
            bottom: 0;
            left: 17px;
            width: 2px;
            background: #e2e8f0;
        }

        .workflow-icon {
            position: relative;
            z-index: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            flex: 0 0 36px;
            width: 36px;
            height: 36px;
            border-radius: 10px;
            background: #f1f5f9;
            color: #64748b;
            font-size: 0.95rem;
        }

        .workflow-step.current .workflow-icon {
            background: #eff6ff;
            color: #2563eb;
        }

        .workflow-step.completed .workflow-icon {
            background: #dcfce7;
            color: #15803d;
        }

        .workflow-step-content {
            min-width: 0;
            padding-top: 1px;
        }

        .workflow-step-title {
            color: #0f172a;
            font-size: 0.85rem;
            font-weight: 600;
            margin-bottom: 3px;
        }

        .workflow-step-description {
            color: #64748b;
            font-size: 0.76rem;
            line-height: 1.5;
        }

        /* REQUESTER INFORMATION */

        .requester-information {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-top: 16px;
        }

        .requester-avatar {
            display: flex;
            align-items: center;
            justify-content: center;
            flex: 0 0 40px;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #eff6ff;
            color: #2563eb;
            font-size: 1.1rem;
        }

        .requester-details {
            min-width: 0;
            overflow-wrap: anywhere;
        }

        .requester-name {
            color: #0f172a;
            font-size: 0.85rem;
            font-weight: 600;
        }

        .requester-email {
            color: #64748b;
            font-size: 0.75rem;
            overflow-wrap: anywhere;
        }

        .requester-role {
            display: inline-block;
            margin-top: 8px;
            padding: 4px 9px;
            background: #eff6ff;
            color: #1d4ed8;
            border-radius: 6px;
            font-size: 0.72rem;
            font-weight: 600;
        }

        /* EDITING INDICATOR */

        .request-edit-status {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 10px;
            margin-top: 10px;
            background: #fef3c7;
            color: #92400e;
            border-radius: 7px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        /* TABLET */

        @media (max-width: 1199.98px) {

            .request-layout {
                grid-template-columns: minmax(0, 1fr);
                gap: 20px;
            }

            .request-sidebar {
                display: grid;
                grid-template-columns:
                    repeat(2, minmax(0, 1fr));
                align-items: start;
            }
        }

        /* MOBILE */

        @media (max-width: 767.98px) {

            .request-page {
                width: 100%;
                min-width: 0;
                max-width: 100%;
            }

            .request-layout {
                grid-template-columns: minmax(0, 1fr);
                gap: 16px;
            }

            .request-page .page-actions,
            .request-page .page-actions .btn {
                width: 100%;
            }

            .request-form-header {
                padding: 16px;
                gap: 10px;
            }

            .request-heading-icon {
                flex: 0 0 38px;
                width: 38px;
                height: 38px;
                font-size: 1rem;
            }

            .request-form-body {
                padding: 16px;
            }

            .request-field-grid {
                grid-template-columns: minmax(0, 1fr);
                gap: 0;
            }

            .request-field {
                margin-bottom: 20px;
            }

            .request-justification {
                min-height: 135px;
            }

            .request-form-footer {
                flex-direction: column;
                align-items: stretch;
                padding: 16px;
            }

            .request-form-actions {
                width: 100%;
            }

            .request-form-actions .btn {
                flex: 1 1 0;
                min-width: 0;
            }

            .request-sidebar {
                display: grid;
                grid-template-columns: minmax(0, 1fr);
                gap: 16px;
            }

            .request-guide-card {
                padding: 16px;
            }

            .request-notice {
                padding: 12px;
            }
        }

        @media (max-width: 359.98px) {

            .request-form-actions {
                flex-direction: column-reverse;
            }

            .request-form-actions .btn {
                width: 100%;
            }
        }

    </style>

</head>

<body>

<div class="app-shell">

    <?php require __DIR__ . "/includes/sidebar.php"; ?>

    <div class="app-main">

        <?php require __DIR__ . "/includes/header.php"; ?>

        <main class="app-content request-page"
              id="mainContent">

            <!-- PAGE HEADING -->

            <div class="page-heading">

                <div class="page-heading-content">

                    <div class="small text-muted mb-2">

                        Employee Workspace

                    </div>

                    <h1 class="page-title">

                        <?= escapeHtml($pageTitle) ?>

                    </h1>

                    <?php if ($isEditing): ?>

                        <p class="page-description">

                            Update request #<?= (int) $requestId ?>
                            before it is reviewed by your Manager.

                        </p>

                        <span class="request-edit-status">

                            <i class="bi bi-clock-history"
                               aria-hidden="true"></i>

                            Pending Approval

                        </span>

                    <?php else: ?>

                        <p class="page-description">

                            Request the equipment you need
                            to perform your work.

                        </p>

                    <?php endif; ?>

                </div>

                <div class="page-actions">

                    <a href="employee_dashboard.php"
                       class="btn btn-outline-secondary">

                        <i class="bi bi-arrow-left me-2"
                           aria-hidden="true"></i>

                        Back to Dashboard

                    </a>

                </div>

            </div>

            <!-- ERROR NOTIFICATION -->

            <?php if ($errorMessage !== ""): ?>

                <div class="alert alert-danger alert-dismissible fade show"
                     role="alert">

                    <i class="bi bi-exclamation-circle me-2"
                       aria-hidden="true"></i>

                    <?= escapeHtml($errorMessage) ?>

                    <button type="button"
                            class="btn-close"
                            data-bs-dismiss="alert"
                            aria-label="Close">
                    </button>

                </div>

            <?php endif; ?>

            <!-- REQUEST LAYOUT -->

            <div class="request-layout">

                <!-- REQUEST FORM -->

                <section class="request-form-card"
                         aria-labelledby="requestFormTitle">

                    <div class="request-form-header">

                        <div class="request-heading-icon"
                             aria-hidden="true">

                            <i class="bi bi-clipboard-check"></i>

                        </div>

                        <div>

                            <h2 class="section-title mb-1"
                                id="requestFormTitle">

                                Request Information

                            </h2>

                            <p class="small text-muted mb-0">

                                Complete the required equipment details.

                            </p>

                        </div>

                    </div>

                    <form action="<?= escapeHtml($formAction) ?>"
                          method="POST"
                          id="assetRequestForm">

                        <!-- SECURITY TOKEN -->

                        <input type="hidden"
                               name="csrf_token"
                               value="<?= escapeHtml(
                                   $_SESSION["request_csrf_token"]
                               ) ?>">

                        <?php if ($isEditing): ?>

                            <input type="hidden"
                                   name="request_id"
                                   value="<?= (int) $requestId ?>">

                        <?php endif; ?>

                        <div class="request-form-body">

                            <div class="request-field-grid">

                                <!-- EQUIPMENT TYPE -->

                                <div class="request-field">

                                    <label for="equipmentType"
                                           class="form-label">

                                        Equipment Type

                                        <span class="required-indicator"
                                              aria-hidden="true">*</span>

                                    </label>

                                    <select class="form-select"
                                            id="equipmentType"
                                            name="equipmentType"
                                            aria-describedby="equipmentHelp"
                                            required>

                                        <option value=""
                                            <?= $equipmentType === ""
                                                ? "selected"
                                                : "" ?>
                                            disabled>

                                            Select equipment

                                        </option>

                                        <?php foreach (
                                            $equipmentTypes as $type
                                        ): ?>

                                            <option value="<?= escapeHtml($type) ?>"
                                                <?= $equipmentType === $type
                                                    ? "selected"
                                                    : "" ?>>

                                                <?= escapeHtml($type) ?>

                                            </option>

                                        <?php endforeach; ?>

                                    </select>

                                    <div class="form-text"
                                         id="equipmentHelp">

                                        Select the equipment required
                                        for your work.

                                    </div>

                                </div>

                                <!-- PRIORITY -->

                                <div class="request-field">

                                    <label for="priority"
                                           class="form-label">

                                        Priority

                                        <span class="required-indicator"
                                              aria-hidden="true">*</span>

                                    </label>

                                    <select class="form-select"
                                            id="priority"
                                            name="priority"
                                            aria-describedby="priorityDescription"
                                            required>

                                        <?php foreach (
                                            $priorities as $option
                                        ): ?>

                                            <option value="<?= escapeHtml($option) ?>"
                                                <?= $priority === $option
                                                    ? "selected"
                                                    : "" ?>>

                                                <?= escapeHtml($option) ?>

                                            </option>

                                        <?php endforeach; ?>

                                    </select>

                                    <div class="priority-description"
                                         id="priorityDescription">

                                        <i class="bi bi-info-circle"
                                           aria-hidden="true"></i>

                                        <span id="priorityHelpText">

                                            Standard business equipment request.

                                        </span>

                                    </div>

                                </div>

                            </div>

                            <!-- BUSINESS JUSTIFICATION -->

                            <div class="request-field">

                                <label for="justification"
                                       class="form-label">

                                    Business Justification

                                    <span class="required-indicator"
                                          aria-hidden="true">*</span>

                                </label>

                                <textarea
                                    class="form-control request-justification"
                                    id="justification"
                                    name="justification"
                                    rows="5"
                                    maxlength="2000"
                                    placeholder="Describe the equipment you need, why it is necessary, and how it will support your work."
                                    aria-describedby="justificationHelp characterCount"
                                    required><?= escapeHtml($justification) ?></textarea>

                                <div class="justification-footer">

                                    <div class="form-text mt-0"
                                         id="justificationHelp">

                                        Provide a clear business reason
                                        for your request.

                                    </div>

                                    <div id="characterCount"
                                         class="character-counter">

                                        0 / 2000

                                    </div>

                                </div>

                            </div>

                            <!-- WORKFLOW NOTICE -->

                            <div class="request-notice">

                                <i class="bi bi-info-circle"
                                   aria-hidden="true"></i>

                                <div>

                                    <?php if ($isEditing): ?>

                                        <div class="request-notice-title">

                                            Editing a pending request

                                        </div>

                                        Your request can only be modified
                                        before a Manager approves or
                                        rejects it.

                                    <?php else: ?>

                                        <div class="request-notice-title">

                                            Request approval required

                                        </div>

                                        Your Manager will review this request.
                                        If approved, IT Staff will arrange
                                        equipment assignment based on
                                        inventory availability.

                                    <?php endif; ?>

                                </div>

                            </div>

                        </div>

                        <!-- FORM ACTIONS -->

                        <div class="request-form-footer">

                            <div class="small text-muted">

                                <i class="bi bi-shield-check me-1"
                                   aria-hidden="true"></i>

                                All fields are required.

                            </div>

                            <div class="request-form-actions">

                                <a href="employee_dashboard.php"
                                   class="btn btn-outline-secondary">

                                    Cancel

                                </a>

                                <button type="submit"
                                        class="btn btn-primary"
                                        id="submitRequestButton">

                                    <i class="bi bi-<?= $isEditing
                                        ? "check-lg"
                                        : "send" ?> me-1"
                                       aria-hidden="true"></i>

                                    <?= escapeHtml($submitLabel) ?>

                                </button>

                            </div>

                        </div>

                    </form>

                </section>

                <!-- REQUEST GUIDANCE -->

                <aside class="request-sidebar"
                       aria-label="Request guidance">

                    <!-- APPROVAL PROCESS -->

                    <section class="request-guide-card">

                        <h2 class="request-guide-title">

                            <i class="bi bi-diagram-3"
                               aria-hidden="true"></i>

                            Request Workflow

                        </h2>

                        <p class="request-guide-description">

                            Follow your equipment request
                            through the approval process.

                        </p>

                        <ol class="request-workflow">

                            <!-- STEP 1 -->

                            <li class="workflow-step <?= $isEditing
                                ? "completed"
                                : "current" ?>">

                                <div class="workflow-icon"
                                     aria-hidden="true">

                                    <i class="bi bi-<?= $isEditing
                                        ? "check-lg"
                                        : "clipboard-plus" ?>"></i>

                                </div>

                                <div class="workflow-step-content">

                                    <div class="workflow-step-title">

                                        1. Submit Request

                                    </div>

                                    <div class="workflow-step-description">

                                        <?= $isEditing
                                            ? "Your request has been submitted."
                                            : "Provide equipment details and business justification." ?>

                                    </div>

                                </div>

                            </li>

                            <!-- STEP 2 -->

                            <li class="workflow-step <?= $isEditing
                                ? "current"
                                : "" ?>">

                                <div class="workflow-icon"
                                     aria-hidden="true">

                                    <i class="bi bi-person-check"></i>

                                </div>

                                <div class="workflow-step-content">

                                    <div class="workflow-step-title">

                                        2. Manager Review

                                    </div>

                                    <div class="workflow-step-description">

                                        Your Manager approves or rejects
                                        the equipment request.

                                    </div>

                                </div>

                            </li>

                            <!-- STEP 3 -->

                            <li class="workflow-step">

                                <div class="workflow-icon"
                                     aria-hidden="true">

                                    <i class="bi bi-pc-display"></i>

                                </div>

                                <div class="workflow-step-content">

                                    <div class="workflow-step-title">

                                        3. IT Fulfillment

                                    </div>

                                    <div class="workflow-step-description">

                                        IT Staff assign available equipment
                                        after approval.

                                    </div>

                                </div>

                            </li>

                            <!-- STEP 4 -->

                            <li class="workflow-step">

                                <div class="workflow-icon"
                                     aria-hidden="true">

                                    <i class="bi bi-check-circle"></i>

                                </div>

                                <div class="workflow-step-content">

                                    <div class="workflow-step-title">

                                        4. Equipment Assigned

                                    </div>

                                    <div class="workflow-step-description">

                                        View your assigned equipment
                                        from your Employee Dashboard.

                                    </div>

                                </div>

                            </li>

                        </ol>

                    </section>

                    <!-- REQUESTER DETAILS -->

                    <section class="request-guide-card">

                        <h2 class="request-guide-title">

                            <i class="bi bi-person-circle"
                               aria-hidden="true"></i>

                            Requester Information

                        </h2>

                        <div class="requester-information">

                            <div class="requester-avatar"
                                 aria-hidden="true">

                                <i class="bi bi-person"></i>

                            </div>

                            <div class="requester-details">

                                <div class="requester-name">

                                    <?= escapeHtml($employee["name"]) ?>

                                </div>

                                <div class="requester-email">

                                    <?= escapeHtml($employee["email"]) ?>

                                </div>

                                <span class="requester-role">

                                    Employee

                                </span>

                            </div>

                        </div>

                        <hr>

                        <p class="small text-muted mb-0">

                            This request will be associated with
                            your authenticated employee account.

                        </p>

                    </section>

                </aside>

            </div>

        </main>

        <?php require __DIR__ . "/includes/footer.php"; ?>

    </div>

</div>

<!-- =====================================================
     FORM INTERACTIONS
====================================================== -->

<script>

document.addEventListener("DOMContentLoaded", function () {

    const justification =
        document.getElementById("justification");

    const characterCount =
        document.getElementById("characterCount");

    const priority =
        document.getElementById("priority");

    const priorityDescription =
        document.getElementById("priorityDescription");

    const priorityHelpText =
        document.getElementById("priorityHelpText");

    const form =
        document.getElementById("assetRequestForm");

    const submitButton =
        document.getElementById("submitRequestButton");

    /* CHARACTER COUNTER */

    function updateCharacterCount() {

        const count = justification.value.length;

        characterCount.textContent =
            count + " / 2000";

        characterCount.classList.toggle(
            "near-limit",
            count >= 1800 && count < 2000
        );

        characterCount.classList.toggle(
            "at-limit",
            count >= 2000
        );

    }

    /* PRIORITY GUIDANCE */

    function updatePriorityDescription() {

        const descriptions = {

            Low:
                "Non-urgent equipment request that can be scheduled later.",

            Normal:
                "Standard business equipment request.",

            High:
                "Urgent equipment need affecting business operations."

        };

        priorityHelpText.textContent =
            descriptions[priority.value] ||
            descriptions.Normal;

        priorityDescription.classList.toggle(
            "high-priority",
            priority.value === "High"
        );

    }

    /* PREVENT EMPTY JUSTIFICATION */

    justification.addEventListener("input", function () {

        justification.setCustomValidity("");

        updateCharacterCount();

    });

    priority.addEventListener(
        "change",
        updatePriorityDescription
    );

    /* PREVENT ACCIDENTAL DOUBLE SUBMISSION */

    form.addEventListener("submit", function (event) {

        if (justification.value.trim() === "") {

            event.preventDefault();

            justification.setCustomValidity(
                "Please enter a valid business justification."
            );

            justification.reportValidity();

            return;

        }

        submitButton.disabled = true;

        submitButton.innerHTML =
            '<span class="spinner-border spinner-border-sm me-2" ' +
            'aria-hidden="true"></span>Saving...';

    });

    /* RESTORE BUTTON AFTER BROWSER BACK NAVIGATION */

    window.addEventListener("pageshow", function (event) {

        if (event.persisted) {

            submitButton.disabled = false;

            submitButton.innerHTML =
                <?= json_encode(
                    '<i class="bi bi-' .
                    ($isEditing ? 'check-lg' : 'send') .
                    ' me-1" aria-hidden="true"></i> ' .
                    $submitLabel
                ) ?>;

        }

    });

    updateCharacterCount();

    updatePriorityDescription();

});

</script>

</body>

</html>