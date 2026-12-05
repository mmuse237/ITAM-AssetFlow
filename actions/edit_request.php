<?php

/* =========================================================
   ASSETFLOW — EDIT ASSET REQUEST
========================================================= */

require_once __DIR__ . "/../config/auth.php";

// Employee access only
$employee = requireRole("Employee");

// Only allow POST requests
requirePostRequest();

// Retrieve authenticated employee ID
$userId = (int) $employee["user_id"];

/* =========================================================
   VALIDATE REQUEST ID
========================================================= */

$requestId = filter_var(
    $_POST["request_id"] ?? null,
    FILTER_VALIDATE_INT,
    ["options" => ["min_range" => 1]]
);

if (!$requestId) {

    http_response_code(400);

    exit("Invalid request.");

}

/* =========================================================
   REDIRECT HELPER
========================================================= */

function requestEditError($requestId, $error) {

    header(
        "Location: ../new_request.php?id=" .
        $requestId .
        "&error=" .
        urlencode($error)
    );

    exit;

}

/* =========================================================
   CSRF VALIDATION
========================================================= */

$csrfToken = $_POST["csrf_token"] ?? "";

$sessionToken = $_SESSION["request_csrf_token"] ?? "";

if (
    !is_string($csrfToken) ||
    !is_string($sessionToken) ||
    strlen($csrfToken) !== 64 ||
    strlen($sessionToken) !== 64 ||
    !hash_equals($sessionToken, $csrfToken)
) {

    requestEditError($requestId, "csrf");

}

/* =========================================================
   ALLOWED REQUEST VALUES
========================================================= */

$equipmentTypes = [

    "Laptop",
    "Desktop Computer",
    "Monitor",
    "Keyboard",
    "Mouse",
    "Headset",
    "Other"

];

$priorities = [

    "Low",
    "Normal",
    "High"

];

/* =========================================================
   RETRIEVE SUBMITTED INFORMATION
========================================================= */

$equipmentType = $_POST["equipmentType"] ?? "";

$priority = $_POST["priority"] ?? "";

$justification = $_POST["justification"] ?? "";

// Validate submitted data types
if (
    !is_string($equipmentType) ||
    !is_string($priority) ||
    !is_string($justification)
) {

    requestEditError($requestId, "invalid");

}

$equipmentType = trim($equipmentType);

$priority = trim($priority);

$justification = trim($justification);

/* =========================================================
   SERVER-SIDE INPUT VALIDATION
========================================================= */

if (
    !in_array($equipmentType, $equipmentTypes, true) ||
    !in_array($priority, $priorities, true) ||
    $justification === "" ||
    !mb_check_encoding($justification, "UTF-8") ||
    mb_strlen($justification, "UTF-8") > 2000 ||
    strpos($justification, "\0") !== false
) {

    requestEditError($requestId, "invalid");

}

/* =========================================================
   SECURE REQUEST UPDATE
========================================================= */

$transactionStarted = false;

try {

    // Begin database transaction
    if (!$conn->begin_transaction()) {

        throw new RuntimeException(
            "Unable to start transaction."
        );

    }

    $transactionStarted = true;

    // Lock and verify request ownership and status
    $stmt = $conn->prepare("
        SELECT request_id
        FROM asset_requests
        WHERE request_id = ?
        AND user_id = ?
        AND status = 'Pending'
        FOR UPDATE
    ");

    if (!$stmt) {

        throw new RuntimeException(
            "Request verification preparation failed."
        );

    }

    $stmt->bind_param(
        "ii",
        $requestId,
        $userId
    );

    if (!$stmt->execute()) {

        throw new RuntimeException(
            "Request verification failed."
        );

    }

    $request = $stmt->get_result()->fetch_assoc();

    $stmt->close();

    // Prevent unauthorized or reviewed request editing
    if (!$request) {

        $conn->rollback();

        $transactionStarted = false;

        http_response_code(403);

        exit(
            "This request is unavailable or cannot be edited."
        );

    }

    /* =====================================================
       UPDATE PENDING REQUEST
    ===================================================== */

    $stmt = $conn->prepare("
        UPDATE asset_requests
        SET
            equipment_type = ?,
            priority = ?,
            justification = ?
        WHERE request_id = ?
        AND user_id = ?
        AND status = 'Pending'
    ");

    if (!$stmt) {

        throw new RuntimeException(
            "Update preparation failed."
        );

    }

    $stmt->bind_param(
        "sssii",
        $equipmentType,
        $priority,
        $justification,
        $requestId,
        $userId
    );

    if (!$stmt->execute()) {

        throw new RuntimeException(
            "Request update failed."
        );

    }

    $stmt->close();

    // Commit database changes
    if (!$conn->commit()) {

        throw new RuntimeException(
            "Unable to commit request update."
        );

    }

    $transactionStarted = false;

    // Redirect after successful update
    header(
        "Location: ../employee_dashboard.php?updated=1"
    );

    exit;

} catch (Throwable $e) {

    // Roll back only if a transaction was started
    if ($transactionStarted) {

        $conn->rollback();

    }

    // Log internal errors securely
    error_log(
        "AssetFlow request update error: " .
        $e->getMessage()
    );

    requestEditError($requestId, "database");

}