/* =========================================================
   ASSETFLOW
   Shared Application JavaScript
========================================================= */

"use strict";

document.addEventListener("DOMContentLoaded", function () {

    /* =====================================================
       01. APPLICATION ELEMENTS
    ===================================================== */

    const body = document.body;
    const sidebar = document.getElementById("appSidebar");
    const sidebarToggle = document.getElementById("sidebarToggle");
    const sidebarBackdrop = document.getElementById("sidebarBackdrop");

    const mobileViewport = window.matchMedia(
        "(max-width: 991.98px)"
    );


    /* =====================================================
       02. RESPONSIVE SIDEBAR
    ===================================================== */

    function openSidebar() {

        if (!sidebar || !mobileViewport.matches) {
            return;
        }

        body.classList.add("sidebar-open");

        sidebar.inert = false;
        sidebar.removeAttribute("aria-hidden");

        if (sidebarToggle) {

            sidebarToggle.setAttribute(
                "aria-expanded", "true"
            );

            sidebarToggle.setAttribute(
                "aria-label", "Close navigation menu"
            );
        }

        const firstLink = sidebar.querySelector("a[href]");

        if (firstLink) {
            firstLink.focus({ preventScroll: true });
        }
    }


    function closeSidebar(restoreFocus = false) {

        if (
            sidebarToggle &&
            mobileViewport.matches &&
            (
                restoreFocus ||
                sidebar?.contains(document.activeElement)
            )
        ) {
            sidebarToggle.focus({ preventScroll: true });
        }

        body.classList.remove("sidebar-open");

        if (sidebarToggle) {

            sidebarToggle.setAttribute(
                "aria-expanded", "false"
            );

            sidebarToggle.setAttribute(
                "aria-label", "Open navigation menu"
            );
        }

        if (sidebar && mobileViewport.matches) {

            sidebar.inert = true;

            sidebar.setAttribute(
                "aria-hidden", "true"
            );
        }
    }


    function synchronizeSidebar() {

        closeSidebar();

        if (sidebar && !mobileViewport.matches) {

            sidebar.inert = false;
            sidebar.removeAttribute("aria-hidden");
        }
    }


    if (sidebarToggle && sidebar) {

        sidebarToggle.addEventListener("click", function () {

            if (body.classList.contains("sidebar-open")) {

                closeSidebar(true);

            } else {

                openSidebar();
            }
        });
    }


    if (sidebarBackdrop) {

        sidebarBackdrop.addEventListener("click", function () {

            closeSidebar(true);
        });
    }


    document.addEventListener("keydown", function (event) {

        if (
            event.key === "Escape" &&
            body.classList.contains("sidebar-open")
        ) {
            closeSidebar(true);
        }
    });


    mobileViewport.addEventListener(
        "change",
        synchronizeSidebar
    );

    synchronizeSidebar();


    /* =====================================================
       03. ACTIVE NAVIGATION HIGHLIGHTING
    ===================================================== */

    const sidebarLinks = document.querySelectorAll(
        ".sidebar-link[href]"
    );


    function updateActiveNavigation() {

        const currentPath = window.location.pathname;
        const currentHash = window.location.hash;

        let matchingLink = null;
        let defaultLink = null;

        sidebarLinks.forEach(function (link) {

            const linkUrl = new URL(
                link.href,
                window.location.origin
            );

            link.classList.remove("active");
            link.removeAttribute("aria-current");

            if (linkUrl.pathname !== currentPath) {
                return;
            }

            if (linkUrl.hash === currentHash) {
                matchingLink = link;
            }

            if (!linkUrl.hash) {
                defaultLink = link;
            }
        });


        const activeLink = matchingLink || defaultLink;

        if (activeLink) {

            activeLink.classList.add("active");

            activeLink.setAttribute(
                "aria-current",
                activeLink.hash ? "location" : "page"
            );
        }
    }


    updateActiveNavigation();

    window.addEventListener(
        "hashchange",
        updateActiveNavigation
    );


    sidebarLinks.forEach(function (link) {

        link.addEventListener("click", function () {

            if (mobileViewport.matches) {
                closeSidebar(true);
            }
        });
    });


    /* =====================================================
       04. REUSABLE CLEAR FILTERS
    ===================================================== */

    const clearFilterButtons = document.querySelectorAll(
        "[data-clear-filters]"
    );


    clearFilterButtons.forEach(function (button) {

        button.addEventListener("click", function (event) {

            event.preventDefault();

            const targetId = button.dataset.clearFilters;

            const filterContainer =
                document.getElementById(targetId);

            if (!filterContainer) {
                return;
            }


            const filterFields =
                filterContainer.querySelectorAll(
                    'input[type="search"], ' +
                    'input[type="text"], ' +
                    'select, ' +
                    'input[type="checkbox"], ' +
                    'input[type="radio"]'
                );


            filterFields.forEach(function (field) {

                if (field.disabled || field.readOnly) {
                    return;
                }

                if (
                    field.type === "checkbox" ||
                    field.type === "radio"
                ) {

                    field.checked = field.defaultChecked;

                } else if (field.tagName === "SELECT") {

                    Array.from(field.options).forEach(
                        function (option) {

                            option.selected =
                                option.defaultSelected;
                        }
                    );

                    if (
                        !field.multiple &&
                        field.selectedIndex === -1
                    ) {
                        field.selectedIndex = 0;
                    }

                } else {

                    field.value = "";
                }
            });


            // Notify existing filtering functions.

            filterFields.forEach(function (field) {

                field.dispatchEvent(
                    new Event("input", {
                        bubbles: true
                    })
                );

                field.dispatchEvent(
                    new Event("change", {
                        bubbles: true
                    })
                );
            });


            const searchField =
                filterContainer.querySelector(
                    'input[type="search"], input[type="text"]'
                );

            if (searchField) {
                searchField.focus({ preventScroll: true });
            }
        });
    });


    /* =====================================================
       05. PASSWORD VISIBILITY
    ===================================================== */

    const passwordToggles = document.querySelectorAll(
        "[data-password-toggle]"
    );


    passwordToggles.forEach(function (button) {

        const inputId = button.dataset.passwordToggle;

        const passwordInput =
            document.getElementById(inputId);

        if (!passwordInput) {
            return;
        }


        button.addEventListener("click", function () {

            const showPassword =
                passwordInput.type === "password";

            passwordInput.type =
                showPassword ? "text" : "password";

            button.setAttribute(
                "aria-label",
                showPassword
                    ? "Hide password"
                    : "Show password"
            );

            button.setAttribute(
                "aria-pressed",
                String(showPassword)
            );


            const icon = button.querySelector(".bi");

            if (icon) {

                icon.classList.toggle(
                    "bi-eye",
                    !showPassword
                );

                icon.classList.toggle(
                    "bi-eye-slash",
                    showPassword
                );
            }
        });
    });


    /* =====================================================
       06. BOOTSTRAP TOOLTIPS
    ===================================================== */

    if (window.bootstrap && window.bootstrap.Tooltip) {

        const tooltipElements = document.querySelectorAll(
            '[data-bs-toggle="tooltip"]'
        );

        tooltipElements.forEach(function (element) {

            window.bootstrap.Tooltip
                .getOrCreateInstance(element);
        });
    }


    /* =====================================================
       07. RESPONSIVE MOBILE TABLES

       Converts supported tables into stacked cards
       using the existing CSS responsive design rules.

       No duplicate records or additional database queries.
    ===================================================== */

    function initializeResponsiveTables() {

        const tables = document.querySelectorAll(
            ".app-content .table-responsive > table"
        );


        tables.forEach(function (table) {

            // Allow individual tables to opt out.

            if (table.hasAttribute("data-no-mobile-cards")) {
                return;
            }


            const tableHead = table.tHead;

            if (!tableHead || tableHead.rows.length !== 1) {
                return;
            }


            const headerCells = Array.from(
                tableHead.rows[0].cells
            );

            if (headerCells.length === 0) {
                return;
            }


            // Skip complex tables with merged headings.

            const complexHeaders = headerCells.some(
                function (cell) {

                    return (
                        cell.colSpan !== 1 ||
                        cell.rowSpan !== 1
                    );
                }
            );

            if (complexHeaders) {
                return;
            }


            const columnLabels = headerCells.map(
                function (cell) {

                    return cell.textContent
                        .replace(/\s+/g, " ")
                        .trim();
                }
            );


            const rows = Array.from(table.tBodies)
                .flatMap(function (tableBody) {

                    return Array.from(tableBody.rows);
                });


            // Only convert compatible tables.
            // Full-width empty-state rows are supported.

            const compatible = rows.every(function (row) {

                const cells = Array.from(row.cells);

                if (
                    cells.length === 1 &&
                    cells[0].colSpan === headerCells.length
                ) {
                    return true;
                }

                return (
                    cells.length === headerCells.length &&
                    cells.every(function (cell) {

                        return (
                            cell.tagName === "TD" &&
                            cell.colSpan === 1 &&
                            cell.rowSpan === 1
                        );
                    })
                );
            });


            if (!compatible) {
                return;
            }


            // Preserve table accessibility semantics.

            table.setAttribute("role", "table");

            tableHead.setAttribute("role", "rowgroup");

            tableHead.rows[0].setAttribute("role", "row");

            headerCells.forEach(function (cell) {

                cell.setAttribute("role", "columnheader");

                if (!cell.hasAttribute("scope")) {
                    cell.setAttribute("scope", "col");
                }
            });


            Array.from(table.tBodies).forEach(
                function (tableBody) {

                    tableBody.setAttribute(
                        "role", "rowgroup"
                    );
                }
            );


            rows.forEach(function (row) {

                row.setAttribute("role", "row");

                Array.from(row.cells).forEach(
                    function (cell, index) {

                        cell.setAttribute("role", "cell");

                        // Do not label full-width empty states.

                        if (cell.colSpan > 1) {
                            return;
                        }

                        cell.dataset.label =
                            columnLabels[index] || "";
                    }
                );
            });


            // Activate the responsive CSS rules.

            table.classList.add("mobile-card-table");

        });
    }


    initializeResponsiveTables();

});

/* End of AssetFlow Application JavaScript */