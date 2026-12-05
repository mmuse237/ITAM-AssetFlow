<?php

/* =========================================================
   ASSETFLOW — EQUIPMENT RETIREMENT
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
   VALIDATE SUBMITTED INFORMATION
========================================================= */

$assetId = filter_var(
    $_POST["asset_id"] ?? null,
    FILTER_VALIDATE_INT,
    ["options" => ["min_range" => 1]]
);

$reasonInput = $_POST["retirement_reason"] ?? "";

if (!$assetId || !is_string($reasonInput)) {

    redirectWithResult("invalid");

}

$retirementReason = trim($reasonInput);

// Obtain staff ID from authenticated account
$staffId = (int) $staff["user_id"];

// Validate retirement reason
if (
    $retirementReason === "" ||
    !mb_check_encoding($retirementReason, "UTF-8") ||
    strlen($retirementReason) > 255 ||
    strpos($retirementReason, "\0") !== false
) {

    redirectWithResult("invalid");

}

/* =========================================================
   SECURE EQUIPMENT RETIREMENT
========================================================= */

$transactionStarted = false;

try {

    // Begin database transaction
    if (!$conn->begin_transaction()) {

        throw new RuntimeException(
            "Unable to start retirement transaction."
        );

    }

    $transactionStarted = true;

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

    // Only available equipment can be retired
    if (
        !$asset ||
        $asset["status"] !== "Available"
    ) {

        throw new DomainException("unavailable");

    }

    /* =====================================================
       VERIFY NO ACTIVE ASSIGNMENTS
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
            "Assignment verification failed."
        );

    }

    $activeAssignment =
        $stmt->get_result()->fetch_assoc();

    $stmt->close();

    if ($activeAssignment) {

        throw new DomainException("unavailable");

    }

    /* =====================================================
       RECORD EQUIPMENT RETIREMENT
    ===================================================== */

    // Use centralized application timezone
    $retiredDate = date("Y-m-d");

    $stmt = $conn->prepare("
        UPDATE assets
        SET
            status = 'Retired',
            retired_date = ?,
            retirement_reason = ?,
            retired_by = ?
        WHERE asset_id = ?
        AND status = 'Available'
    ");

    $stmt->bind_param(
        "ssii",
        $retiredDate,
        $retirementReason,
        $staffId,
        $assetId
    );

    if (!$stmt->execute()) {

        throw new RuntimeException(
            "Equipment retirement failed."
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
            "Unable to commit equipment retirement."
        );

    }

    $transactionStarted = false;

    redirectWithResult("retired");

} catch (Throwable $e) {

    // Roll back incomplete database changes
    if ($transactionStarted) {

        $conn->rollback();

    }

    // Handle unavailable equipment
    if (
        $e instanceof DomainException &&
        $e->getMessage() === "unavailable"
    ) {

        redirectWithResult("unavailable");

    }

    // Log internal errors securely
    error_log(
        "AssetFlow equipment retirement error: " .
        $e->getMessage()
    );

    redirectWithResult("error");

}