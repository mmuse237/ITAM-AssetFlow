<?php

/* =========================================================
   ASSETFLOW — EQUIPMENT ASSIGNMENT
========================================================= */

require_once __DIR__ . "/../config/auth.php";

/* =========================================================
   AUTHENTICATION AND SECURITY
========================================================= */

// IT Staff access only
$staff = requireRole("IT Staff");

// Enforce POST and CSRF protection
requirePostRequest();
requireCsrfToken();

/* =========================================================
   REDIRECT HELPER
========================================================= */

function redirectWithResult($result) {

    header(
        "Location: ../it_dashboard.php?result=" .
        urlencode($result)
    );

    exit;

}

/* =========================================================
   VALIDATE SUBMITTED DATA
========================================================= */

$requestId = filter_var(
    $_POST["request_id"] ?? null,
    FILTER_VALIDATE_INT,
    ["options" => ["min_range" => 1]]
);

$assetId = filter_var(
    $_POST["asset_id"] ?? null,
    FILTER_VALIDATE_INT,
    ["options" => ["min_range" => 1]]
);

if (!$requestId || !$assetId) {

    redirectWithResult("invalid");

}

/* =========================================================
   SECURE EQUIPMENT ASSIGNMENT
========================================================= */

$transactionStarted = false;

try {

    // Begin database transaction
    if (!$conn->begin_transaction()) {

        throw new RuntimeException(
            "Unable to start assignment transaction."
        );

    }

    $transactionStarted = true;

    /* =====================================================
       LOCK AND VERIFY APPROVED REQUEST
    ===================================================== */

    $stmt = $conn->prepare("
        SELECT
            request_id,
            user_id,
            equipment_type,
            status
        FROM asset_requests
        WHERE request_id = ?
        FOR UPDATE
    ");

    $stmt->bind_param("i", $requestId);

    if (!$stmt->execute()) {

        throw new RuntimeException(
            "Request verification failed."
        );

    }

    $request = $stmt->get_result()->fetch_assoc();

    $stmt->close();

    if (
        !$request ||
        $request["status"] !== "Approved"
    ) {

        throw new DomainException("invalid");

    }

    $employeeId = (int) $request["user_id"];

    /* =====================================================
       VERIFY RECIPIENT ACCOUNT
    ===================================================== */

    $stmt = $conn->prepare("
        SELECT
            user_id,
            role,
            is_active
        FROM users
        WHERE user_id = ?
        FOR UPDATE
    ");

    $stmt->bind_param("i", $employeeId);

    if (!$stmt->execute()) {

        throw new RuntimeException(
            "Employee verification failed."
        );

    }

    $employee = $stmt->get_result()->fetch_assoc();

    $stmt->close();

    if (
        !$employee ||
        $employee["role"] !== "Employee" ||
        (int) $employee["is_active"] !== 1
    ) {

        throw new DomainException("invalid");

    }

    /* =====================================================
       PREVENT DUPLICATE REQUEST FULFILLMENT
    ===================================================== */

    $stmt = $conn->prepare("
        SELECT assignment_id
        FROM asset_assignments
        WHERE request_id = ?
        LIMIT 1
        FOR UPDATE
    ");

    $stmt->bind_param("i", $requestId);

    if (!$stmt->execute()) {

        throw new RuntimeException(
            "Request assignment verification failed."
        );

    }

    $existingRequest =
        $stmt->get_result()->fetch_assoc();

    $stmt->close();

    if ($existingRequest) {

        throw new DomainException("duplicate");

    }

    /* =====================================================
       LOCK AND VERIFY SELECTED EQUIPMENT
    ===================================================== */

    $stmt = $conn->prepare("
        SELECT
            asset_id,
            asset_type,
            status
        FROM assets
        WHERE asset_id = ?
        FOR UPDATE
    ");

    $stmt->bind_param("i", $assetId);

    if (!$stmt->execute()) {

        throw new RuntimeException(
            "Equipment verification failed."
        );

    }

    $asset = $stmt->get_result()->fetch_assoc();

    $stmt->close();

    // Equipment must be available and match the request
    if (
        !$asset ||
        $asset["status"] !== "Available" ||
        $asset["asset_type"] !==
            $request["equipment_type"]
    ) {

        throw new DomainException("unavailable");

    }

    /* =====================================================
       PREVENT DUPLICATE ACTIVE ASSIGNMENTS
    ===================================================== */

    $stmt = $conn->prepare("
        SELECT assignment_id
        FROM asset_assignments
        WHERE asset_id = ?
        AND assignment_status = 'Active'
        LIMIT 1
        FOR UPDATE
    ");

    $stmt->bind_param("i", $assetId);

    if (!$stmt->execute()) {

        throw new RuntimeException(
            "Active assignment verification failed."
        );

    }

    $activeAssignment =
        $stmt->get_result()->fetch_assoc();

    $stmt->close();

    if ($activeAssignment) {

        throw new DomainException("unavailable");

    }

    /* =====================================================
       CREATE ACTIVE ASSIGNMENT
    ===================================================== */

    // Use centralized application timezone
    $assignedDate = date("Y-m-d");

    $stmt = $conn->prepare("
        INSERT INTO asset_assignments (
            asset_id,
            user_id,
            request_id,
            assigned_date,
            assignment_status
        )
        VALUES (?, ?, ?, ?, 'Active')
    ");

    $stmt->bind_param(
        "iiis",
        $assetId,
        $employeeId,
        $requestId,
        $assignedDate
    );

    if (!$stmt->execute()) {

        throw new RuntimeException(
            "Unable to create equipment assignment."
        );

    }

    $stmt->close();

    /* =====================================================
       UPDATE EQUIPMENT AVAILABILITY
    ===================================================== */

    $stmt = $conn->prepare("
        UPDATE assets
        SET status = 'Assigned'
        WHERE asset_id = ?
        AND status = 'Available'
    ");

    $stmt->bind_param("i", $assetId);

    if (!$stmt->execute()) {

        throw new RuntimeException(
            "Unable to update equipment status."
        );

    }

    $affectedRows = $stmt->affected_rows;

    $stmt->close();

    if ($affectedRows !== 1) {

        throw new DomainException("unavailable");

    }

    /* =====================================================
       COMMIT DATABASE CHANGES
    ===================================================== */

    if (!$conn->commit()) {

        throw new RuntimeException(
            "Unable to commit equipment assignment."
        );

    }

    $transactionStarted = false;

    redirectWithResult("success");

} catch (Throwable $e) {

    // Roll back incomplete database changes
    if ($transactionStarted) {

        $conn->rollback();

    }

    $reason = $e->getMessage();

    // Return only recognized business error messages
    if (
        $e instanceof DomainException &&
        in_array(
            $reason,
            ["invalid", "duplicate", "unavailable"],
            true
        )
    ) {

        redirectWithResult($reason);

    }

    // Handle duplicate database records
    if (
        $e instanceof mysqli_sql_exception &&
        (int) $e->getCode() === 1062
    ) {

        redirectWithResult("duplicate");

    }

    // Log internal errors securely
    error_log(
        "AssetFlow assignment error: " .
        $e->getMessage()
    );

    redirectWithResult("error");

}