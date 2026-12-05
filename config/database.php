<?php

/* =========================================================
   ASSETFLOW — DATABASE CONFIGURATION
========================================================= */

/* =========================================================
   APPLICATION TIMEZONE
========================================================= */

date_default_timezone_set("America/Chicago");

/* =========================================================
   DATABASE CONNECTION SETTINGS
========================================================= */

$host = "localhost";

$username = "root";

$password = "";

$database = "itam_db";

/* =========================================================
   DATABASE ERROR REPORTING
========================================================= */

mysqli_report(
    MYSQLI_REPORT_ERROR |
    MYSQLI_REPORT_STRICT
);

/* =========================================================
   ESTABLISH DATABASE CONNECTION
========================================================= */

try {

    $conn = new mysqli(
        $host,
        $username,
        $password,
        $database
    );

    /* =====================================================
       CHARACTER ENCODING
    ===================================================== */

    $conn->set_charset("utf8mb4");

    /* =====================================================
       DATABASE TIMEZONE
    ===================================================== */

    $timezoneOffset = date("P");

    $stmt = $conn->prepare(
        "SET SESSION time_zone = ?"
    );

    $stmt->bind_param(
        "s",
        $timezoneOffset
    );

    $stmt->execute();

    $stmt->close();

} catch (Throwable $e) {

    // Record technical details internally
    error_log(
        "AssetFlow database connection error: " .
        $e->getMessage()
    );

    // Display a safe error message
    http_response_code(503);

    exit(
        "The system is temporarily unavailable. " .
        "Please try again later."
    );

}