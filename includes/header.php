<?php

/* =========================================================
   ASSETFLOW — SHARED APPLICATION HEADER
========================================================= */

require_once __DIR__ . "/../config/auth.php";

$headerUser = requireLogin();

$headerName = $headerUser["name"];
$headerRole = $headerUser["role"];
$headerEmail = $headerUser["email"];
$headerBase = ITAM_BASE_URL;

/* DASHBOARD ROUTES */

$headerDashboardRoutes = [
    "Employee" => "employee_dashboard.php",
    "Manager" => "manager_dashboard.php",
    "IT Staff" => "it_dashboard.php",
    "Administrator" => "admin_dashboard.php"
];

$headerDashboard = $headerDashboardRoutes[$headerRole];

/* PAGE TITLES */

$headerCurrentPage = basename(
    $_SERVER["SCRIPT_NAME"] ?? ""
);

$headerPageTitles = [
    "employee_dashboard.php" => "Dashboard",
    "manager_dashboard.php" => "Dashboard",
    "it_dashboard.php" => "Dashboard",
    "admin_dashboard.php" => "Dashboard",
    "new_request.php" => "Asset Request",
    "request_details.php" => "Request Details",
    "admin_users.php" => "User Management",
    "admin_assets.php" => "Equipment Management",
    "account_settings.php" => "Account Settings"
];

$headerTitle = $pageTitle ??
    ($headerPageTitles[$headerCurrentPage] ?? "Workspace");

/* GENERATE USER INITIALS */

$headerInitials = "";

$headerNameParts = preg_split(
    "/\s+/u",
    trim($headerName),
    -1,
    PREG_SPLIT_NO_EMPTY
);

if (!empty($headerNameParts)) {

    $headerInitials = mb_substr(
        $headerNameParts[0],
        0,
        1,
        "UTF-8"
    );

    if (count($headerNameParts) > 1) {

        $headerInitials .= mb_substr(
            $headerNameParts[count($headerNameParts) - 1],
            0,
            1,
            "UTF-8"
        );

    }

}

$headerInitials = mb_strtoupper(
    $headerInitials ?: "U",
    "UTF-8"
);

?>

<!-- APPLICATION HEADER -->

<header class="app-header" id="appHeader">

    <div class="header-left">

        <!-- MOBILE NAVIGATION -->

        <button
            type="button"
            class="sidebar-toggle"
            id="sidebarToggle"
            aria-label="Open navigation menu"
            aria-controls="appSidebar"
            aria-expanded="false">

            <i class="bi bi-list fs-4"
               aria-hidden="true"></i>

        </button>

        <!-- BREADCRUMB -->

        <nav aria-label="Breadcrumb">

            <ol class="breadcrumb">

                <li class="breadcrumb-item">

                    <a href="<?= escapeHtml(
                        $headerBase . $headerDashboard
                    ) ?>">

                        <i class="bi bi-house-door me-1"
                           aria-hidden="true"></i>

                        Workspace

                    </a>

                </li>

                <li class="breadcrumb-item active"
                    aria-current="page">

                    <?= escapeHtml($headerTitle) ?>

                </li>

            </ol>

        </nav>

    </div>

    <!-- HEADER ACCOUNT AREA -->

    <div class="header-right">

        <span class="header-role">

            <?= escapeHtml($headerRole) ?>

        </span>

        <div class="dropdown">

            <button
                type="button"
                class="header-account"
                id="headerAccountMenu"
                data-bs-toggle="dropdown"
                aria-expanded="false"
                aria-label="Open account menu">

                <span class="avatar"
                      aria-hidden="true">

                    <?= escapeHtml($headerInitials) ?>

                </span>

                <span class="text-start">

                    <span class="header-account-name d-block">

                        <?= escapeHtml($headerName) ?>

                    </span>

                    <span class="header-account-role d-block">

                        <?= escapeHtml($headerRole) ?>

                    </span>

                </span>

                <i class="bi bi-chevron-down small text-muted"
                   aria-hidden="true"></i>

            </button>

            <!-- ACCOUNT DROPDOWN -->

            <ul class="dropdown-menu dropdown-menu-end"
                aria-labelledby="headerAccountMenu"
                style="min-width: 250px;">

                <li>

                    <div class="px-3 py-2">

                        <div class="fw-semibold text-break">

                            <?= escapeHtml($headerName) ?>

                        </div>

                        <div class="small text-muted text-break">

                            <?= escapeHtml($headerEmail) ?>

                        </div>

                    </div>

                </li>

                <li>
                    <hr class="dropdown-divider">
                </li>

                <!-- DASHBOARD -->

                <li>

                    <a class="dropdown-item"
                       href="<?= escapeHtml(
                           $headerBase . $headerDashboard
                       ) ?>">

                        <i class="bi bi-grid-1x2"
                           aria-hidden="true"></i>

                        Dashboard

                    </a>

                </li>

                <!-- ACCOUNT SETTINGS -->

                <li>

                    <a class="dropdown-item"
                       href="<?= escapeHtml(
                           $headerBase . "account_settings.php"
                       ) ?>">

                        <i class="bi bi-gear"
                           aria-hidden="true"></i>

                        Account Settings

                    </a>

                </li>

                <li>
                    <hr class="dropdown-divider">
                </li>

                <!-- SECURE SIGN OUT -->

                <li>

                    <form
                        action="<?= escapeHtml(
                            $headerBase . "actions/logout.php"
                        ) ?>"
                        method="POST"
                        class="m-0">

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= escapeHtml(csrfToken()) ?>">

                        <button
                            type="submit"
                            class="dropdown-item text-danger">

                            <i class="bi bi-box-arrow-right"
                               aria-hidden="true"></i>

                            Sign Out

                        </button>

                    </form>

                </li>

            </ul>

        </div>

    </div>

</header>