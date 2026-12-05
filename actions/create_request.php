<?php

/* =========================================================
   ASSETFLOW — CREATE ASSET REQUEST
========================================================= */

require_once __DIR__ . "/../config/auth.php";

// Employee access only
$employee = requireRole("Employee");

// Only allow POST requests
requirePostRequest();

/* =========================================================
   REDIRECT HELPER
========================================================= */

function requestCreationError($error) {

    header(
        "Location: ../new_request.php?error=" .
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

    requestCreationError("csrf");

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

// Obtain user ID from authenticated account
$userId = (int) $employee["user_id"];

$equipmentType = $_POST["equipmentType"] ?? "";

$priority = $_POST["priority"] ?? "";

$justification = $_POST["justification"] ?? "";

// Validate submitted data types
if (
    !is_string($equipmentType) ||
    !is_string($priority) ||
    !is_string($justification)
) {

    requestCreationError("invalid");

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

    requestCreationError("invalid");

}

/* =========================================================
   CREATE REQUEST
========================================================= */

try {

    $stmt = $conn->prepare("
        INSERT INTO asset_requests (
            user_id,
            equipment_type,
            priority,
            justification,
            status,
            request_date
        )
        VALUES (?, ?, ?, ?, 'Pending', ?)
    ");

    if (!$stmt) {

        throw new RuntimeException(
            "Statement preparation failed."
        );

    }

    // Use the centralized application timezone
    $requestDate = date("Y-m-d");

    $stmt->bind_param(
        "issss",
        $userId,
        $equipmentType,
        $priority,
        $justification,
        $requestDate
    );

    if (!$stmt->execute()) {

        throw new RuntimeException(
            "Request insertion failed."
        );

    }

    $stmt->close();

    // Redirect after successful submission
    header(
        "Location: ../employee_dashboard.php?submitted=1"
    );

    exit;

} catch (Throwable $e) {

    // Log internal errors securely
    error_log(
        "AssetFlow request creation error: " .
        $e->getMessage()
    );

    requestCreationError("database");

}