<?php

/* =========================================================
   ASSETFLOW
   Manager Request Approval and Rejection
========================================================= */

require_once __DIR__ . "/../config/auth.php";


/* =========================================================
   01. AUTHENTICATION AND SECURITY
========================================================= */

$manager = requireRole("Manager");

requirePostRequest();
requireCsrfToken();


/* =========================================================
   02. REDIRECT HELPER
========================================================= */

function redirectManagerDashboard($result) {

    header(
        "Location: ../manager_dashboard.php?" . $result
    );

    exit;
}


/* =========================================================
   03. VALIDATE REQUEST DATA
========================================================= */

$request_id = filter_var(
    $_POST["request_id"] ?? null,
    FILTER_VALIDATE_INT,
    ["options" => ["min_range" => 1]]
);

$action = $_POST["action"] ?? "";

if ($request_id === false || $request_id === null) {

    redirectManagerDashboard("error=invalid_request");
}

if (!is_string($action)) {

    redirectManagerDashboard("error=invalid_action");
}


/* =========================================================
   04. DETERMINE APPROVAL DECISION
========================================================= */

switch ($action) {

    case "approve":

        $status = "Approved";
        break;

    case "reject":

        $status = "Rejected";
        break;

    default:

        redirectManagerDashboard("error=invalid_action");
}


/* =========================================================
   05. UPDATE PENDING REQUEST ONLY
========================================================= */

try {

    $stmt = $conn->prepare(
        "UPDATE asset_requests
         SET status = ?
         WHERE request_id = ?
         AND status = 'Pending'"
    );

    if (!$stmt) {

        throw new RuntimeException(
            "Unable to prepare request update."
        );
    }

    $stmt->bind_param(
        "si",
        $status,
        $request_id
    );

    if (!$stmt->execute()) {

        throw new RuntimeException(
            "Unable to update request status."
        );
    }

    $affectedRows = $stmt->affected_rows;

    $stmt->close();


    /* =====================================================
       06. VERIFY UPDATE RESULT
    ===================================================== */

    if ($affectedRows !== 1) {

        redirectManagerDashboard("error=not_pending");
    }


    /* =====================================================
       07. SUCCESSFUL APPROVAL OR REJECTION
    ===================================================== */

    redirectManagerDashboard("updated=1");

} catch (Throwable $exception) {

    error_log(
        "AssetFlow request update failed: " .
        $exception->getMessage()
    );

    redirectManagerDashboard("error=update_failed");
}