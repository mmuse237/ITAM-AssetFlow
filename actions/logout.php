<?php

/* =========================================================
   ASSETFLOW — SECURE LOGOUT
========================================================= */

require_once __DIR__ . "/../config/auth.php";

// Prevent caching of the logout response
preventPageCaching();

// Only allow POST requests
requirePostRequest();

// Verify the session security token
requireCsrfToken();

// Clear session data, remove the session cookie,
// destroy the session and redirect to the login page
endUserSession();