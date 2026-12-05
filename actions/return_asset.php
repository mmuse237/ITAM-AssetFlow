<?php

/* =========================================================
   ASSETFLOW — EQUIPMENT RETURN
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
   VALIDATE ASSIGNMENT ID
========================================================= */

$assignmentId = filter_var(
    $_POST["assignment_id"] ?? null,
    FILTER_VALIDATE_INT,
    ["options" => ["min_range" => 1]]
);

if (!$assignmentId) {

    redirectWithResult("invalid");

}

/* =========================================================
   SECURE EQUIPMENT RETURN
========================================================= */

$transactionStarted = false;

try {

    // Begin database transaction
    if (!$conn->begin_transaction()) {

        throw new RuntimeException(
            "Unable to start return transaction."
        );

    }

    $transactionStarted = true;

    /* =====================================================
       RETRIEVE ASSIGNMENT
    ===================================================== */

    $stmt = $conn->prepare("
        SELECT
            assignment_id,
            asset_id
        FROM asset_assignments
        WHERE assignment_id = ?
        LIMIT 1
    ");

    $stmt->bind_param("i", $assignmentId);

    if (!$stmt->execute()) {

        throw new RuntimeException(
            "Assignment lookup failed."
        );

    }

    $assignment = $stmt->get_result()->fetch_assoc();

    $stmt->close();

    if (!$assignment) {

        throw new DomainException("invalid");

    }

    $assetId = (int) $assignment["asset_id"];

    /* =====================================================
       LOCK AND VERIFY EQUIPMENT
    ===================================================== */

    $stmt = $conn->prepare("
        SELECT
            asset_id,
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

    if (
        !$asset ||
        $asset["status"] !== "Assigned"
    ) {

        throw new DomainException("invalid");

    }

    /* =====================================================
       LOCK AND VERIFY ACTIVE ASSIGNMENT
    ===================================================== */

    $stmt = $conn->prepare("
        SELECT
            assignment_id,
            asset_id,
            assignment_status
        FROM asset_assignments
        WHERE assignment_id = ?
        FOR UPDATE
    ");

    $stmt->bind_param("i", $assignmentId);

    if (!$stmt->execute()) {

        throw new RuntimeException(
            "Assignment verification failed."
        );

    }

    $assignment = $stmt->get_result()->fetch_assoc();

    $stmt->close();

    if (
        !$assignment ||
        (int) $assignment["asset_id"] !== $assetId ||
        $assignment["assignment_status"] !== "Active"
    ) {

        throw new DomainException("invalid");

    }

    /* =====================================================
       VERIFY INVENTORY CONSISTENCY
    ===================================================== */

    $stmt = $conn->prepare("
        SELECT assignment_id
        FROM asset_assignments
        WHERE asset_id = ?
        AND assignment_status = 'Active'
        AND assignment_id <> ?
        LIMIT 1
        FOR UPDATE
    ");

    $stmt->bind_param(
        "ii",
        $assetId,
        $assignmentId
    );

    if (!$stmt->execute()) {

        throw new RuntimeException(
            "Inventory consistency check failed."
        );

    }

    $otherAssignment =
        $stmt->get_result()->fetch_assoc();

    $stmt->close();

    if ($otherAssignment) {

        throw new RuntimeException(
            "Multiple active assignments detected."
        );

    }

    /* =====================================================
       RECORD EQUIPMENT RETURN
    ===================================================== */

    // Use centralized application timezone
    $returnedDate = date("Y-m-d");

    $stmt = $conn->prepare("
        UPDATE asset_assignments
        SET
            assignment_status = 'Returned',
            returned_date = ?
        WHERE assignment_id = ?
        AND assignment_status = 'Active'
    ");

    $stmt->bind_param(
        "si",
        $returnedDate,
        $assignmentId
    );

    if (!$stmt->execute()) {

        throw new RuntimeException(
            "Unable to record equipment return."
        );

    }

    $affectedRows = $stmt->affected_rows;

    $stmt->close();

    if ($affectedRows !== 1) {

        throw new DomainException("invalid");

    }

    /* =====================================================
       RESTORE EQUIPMENT AVAILABILITY
    ===================================================== */

    $stmt = $conn->prepare("
        UPDATE assets
        SET status = 'Available'
        WHERE asset_id = ?
        AND status = 'Assigned'
    ");

    $stmt->bind_param("i", $assetId);

    if (!$stmt->execute()) {

        throw new RuntimeException(
            "Unable to restore equipment availability."
        );

    }

    $affectedRows = $stmt->affected_rows;

    $stmt->close();

    if ($affectedRows !== 1) {

        throw new RuntimeException(
            "Equipment status update failed."
        );

    }

    /* =====================================================
       COMMIT DATABASE CHANGES
    ===================================================== */

    if (!$conn->commit()) {

        throw new RuntimeException(
            "Unable to commit equipment return."
        );

    }

    $transactionStarted = false;

    redirectWithResult("returned");

} catch (Throwable $e) {

    // Roll back incomplete database changes
    if ($transactionStarted) {

        $conn->rollback();

    }

    // Handle invalid return attempts
    if (
        $e instanceof DomainException &&
        $e->getMessage() === "invalid"
    ) {

        redirectWithResult("invalid");

    }

    // Log internal errors securely
    error_log(
        "AssetFlow equipment return error: " .
        $e->getMessage()
    );

    redirectWithResult("error");

}