<?php

/* =========================================================
   ASSETFLOW — SHARED ROLE-BASED NAVIGATION
========================================================= */

require_once __DIR__ . "/../config/auth.php";

$sidebarUser = requireLogin();

$sidebarRole = $sidebarUser["role"];
$sidebarName = $sidebarUser["name"];
$sidebarBase = ITAM_BASE_URL;

$currentPage = basename(
    $_SERVER["SCRIPT_NAME"] ?? ""
);

$activePage = $activePage ?? $currentPage;

/* DASHBOARD ROUTES */

$dashboardRoutes = [
    "Employee" => "employee_dashboard.php",
    "Manager" => "manager_dashboard.php",
    "IT Staff" => "it_dashboard.php",
    "Administrator" => "admin_dashboard.php"
];

$sidebarDashboard = $dashboardRoutes[$sidebarRole];

/* EMPLOYEE NAVIGATION */

$employeeMenu = [

    [
        "label" => "Dashboard",
        "icon" => "grid-1x2",
        "url" => "employee_dashboard.php"
    ],

    [
        "label" => "My Requests",
        "icon" => "clipboard-check",
        "url" => "employee_dashboard.php#requests"
    ],

    [
        "label" => "New Asset Request",
        "icon" => "plus-circle",
        "url" => "new_request.php"
    ],

    [
        "label" => "Assigned Equipment",
        "icon" => "pc-display",
        "url" => "employee_dashboard.php#equipment"
    ],

    [
        "label" => "Return History",
        "icon" => "arrow-return-left",
        "url" => "employee_dashboard.php#returns"
    ]

];

/* MANAGER NAVIGATION */

$managerMenu = [

    [
        "label" => "Dashboard",
        "icon" => "grid-1x2",
        "url" => "manager_dashboard.php"
    ],

    [
        "label" => "Pending Requests",
        "icon" => "clipboard-check",
        "url" => "manager_dashboard.php#pending-requests"
    ],

    [
        "label" => "Request History",
        "icon" => "clock-history",
        "url" => "manager_dashboard.php#request-history"
    ]

];

/* IT STAFF NAVIGATION */

$itStaffMenu = [

    [
        "label" => "Dashboard",
        "icon" => "grid-1x2",
        "url" => "it_dashboard.php"
    ],

    [
        "label" => "Approved Requests",
        "icon" => "clipboard-check",
        "url" => "it_dashboard.php#approved-requests"
    ],

    [
        "label" => "Equipment Inventory",
        "icon" => "pc-display",
        "url" => "it_dashboard.php#inventory"
    ],

    [
        "label" => "Active Assignments",
        "icon" => "arrow-left-right",
        "url" => "it_dashboard.php#active-assignments"
    ],

    [
        "label" => "Assignment History",
        "icon" => "clock-history",
        "url" => "it_dashboard.php#assignment-history"
    ],

    [
        "label" => "Retirement History",
        "icon" => "archive",
        "url" => "it_dashboard.php#retirement-history"
    ]

];

/* ADMINISTRATOR NAVIGATION */

$administratorMenu = [

    [
        "label" => "Dashboard",
        "icon" => "grid-1x2",
        "url" => "admin_dashboard.php"
    ],

    [
        "label" => "User Management",
        "icon" => "people",
        "url" => "admin_users.php"
    ],

    [
        "label" => "Equipment Management",
        "icon" => "pc-display",
        "url" => "admin_assets.php"
    ],

    [
        "label" => "All Requests",
        "icon" => "clipboard-data",
        "url" => "admin_dashboard.php#requests"
    ],

    [
        "label" => "Assignments",
        "icon" => "arrow-left-right",
        "url" => "admin_dashboard.php#assignments"
    ],

    [
        "label" => "Retirement History",
        "icon" => "archive",
        "url" => "admin_dashboard.php#retirement-history"
    ]

];

/* SELECT ROLE-BASED MENU */

$roleMenus = [

    "Employee" => $employeeMenu,

    "Manager" => $managerMenu,

    "IT Staff" => $itStaffMenu,

    "Administrator" => $administratorMenu

];

$sidebarMenu = $roleMenus[$sidebarRole] ?? [];

/* GENERATE USER INITIALS */

$sidebarInitials = "";

$nameParts = preg_split(
    "/\s+/u",
    trim($sidebarName),
    -1,
    PREG_SPLIT_NO_EMPTY
);

if (!empty($nameParts)) {

    $sidebarInitials = mb_substr(
        $nameParts[0],
        0,
        1,
        "UTF-8"
    );

    if (count($nameParts) > 1) {

        $sidebarInitials .= mb_substr(
            $nameParts[count($nameParts) - 1],
            0,
            1,
            "UTF-8"
        );

    }

}

$sidebarInitials = mb_strtoupper(
    $sidebarInitials ?: "U",
    "UTF-8"
);

?>

<!-- APPLICATION SIDEBAR -->

<aside
    class="app-sidebar"
    id="appSidebar"
    aria-label="Application sidebar">

    <!-- ASSETFLOW BRAND -->

    <a class="sidebar-brand"
       href="<?= escapeHtml(
           $sidebarBase . $sidebarDashboard
       ) ?>">

        <span class="brand-logo">

            <img
                src="<?= escapeHtml(
                    $sidebarBase . "assets/logo.svg"
                ) ?>"
                alt=""
                width="42"
                height="42">

        </span>

        <div>

            <div class="brand-name">
                AssetFlow
            </div>

            <div class="brand-subtitle">
                IT Asset Management
            </div>

        </div>

    </a>

    <!-- NAVIGATION BODY -->

    <div class="sidebar-body">

        <nav aria-label="Main navigation">

            <!-- WORKSPACE -->

            <div class="sidebar-section">

                <div class="sidebar-section-label">
                    Workspace
                </div>

                <ul class="sidebar-nav">

                    <?php foreach ($sidebarMenu as $menuItem): ?>

                        <?php

                        $isActive =
                            $activePage === $menuItem["url"];

                        ?>

                        <li>

                            <a
                                href="<?= escapeHtml(
                                    $sidebarBase . $menuItem["url"]
                                ) ?>"

                                class="sidebar-link<?= $isActive
                                    ? " active"
                                    : "" ?>"

                                <?php if ($isActive): ?>
                                    aria-current="page"
                                <?php endif; ?>>

                                <i
                                    class="bi bi-<?= escapeHtml(
                                        $menuItem["icon"]
                                    ) ?>"
                                    aria-hidden="true">
                                </i>

                                <span>

                                    <?= escapeHtml(
                                        $menuItem["label"]
                                    ) ?>

                                </span>

                            </a>

                        </li>

                    <?php endforeach; ?>

                </ul>

            </div>

            <!-- PREFERENCES -->

            <div class="sidebar-section">

                <div class="sidebar-section-label">
                    Preferences
                </div>

                <ul class="sidebar-nav">

                    <li>

                        <a
                            href="<?= escapeHtml(
                                $sidebarBase .
                                "account_settings.php"
                            ) ?>"

                            class="sidebar-link<?= $currentPage ===
                                "account_settings.php"
                                ? " active"
                                : "" ?>"

                            <?php if (
                                $currentPage ===
                                "account_settings.php"
                            ): ?>
                                aria-current="page"
                            <?php endif; ?>>

                            <i class="bi bi-gear"
                               aria-hidden="true"></i>

                            <span>
                                Account Settings
                            </span>

                        </a>

                    </li>

                </ul>

            </div>

        </nav>

    </div>

    <!-- ACCOUNT AND SECURE LOGOUT -->

    <div class="sidebar-footer">

        <div class="sidebar-user">

            <div class="avatar"
                 aria-hidden="true">

                <?= escapeHtml($sidebarInitials) ?>

            </div>

            <div class="sidebar-user-info">

                <div class="sidebar-user-name"
                     title="<?= escapeHtml($sidebarName) ?>">

                    <?= escapeHtml($sidebarName) ?>

                </div>

                <div class="sidebar-user-role">

                    <?= escapeHtml($sidebarRole) ?>

                </div>

            </div>

            <!-- SECURE SIGN OUT FORM -->

            <form
                action="<?= escapeHtml(
                    $sidebarBase . "actions/logout.php"
                ) ?>"
                method="POST"
                class="m-0 flex-shrink-0">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= escapeHtml(csrfToken()) ?>">

                <button
                    type="submit"
                    class="sidebar-logout"
                    style="border: 0; background: transparent; cursor: pointer;"
                    title="Sign out"
                    aria-label="Sign out">

                    <i class="bi bi-box-arrow-right"
                       aria-hidden="true"></i>

                </button>

            </form>

        </div>

    </div>

</aside>

<!-- MOBILE NAVIGATION BACKDROP -->

<div
    class="sidebar-backdrop"
    id="sidebarBackdrop"
    aria-hidden="true">
</div>