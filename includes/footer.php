<?php

/* =========================================================
   ASSETFLOW
   Shared Application Footer
========================================================= */

require_once __DIR__ . "/../config/auth.php";

$footerBase = ITAM_BASE_URL;
$footerYear = date("Y");

?>

<!-- =====================================================
     ASSETFLOW APPLICATION FOOTER
====================================================== -->

<footer class="app-footer">

    <!-- Copyright and branding -->

    <div>

        <span class="footer-brand">

            &copy; <?php echo escapeHtml($footerYear); ?>
            AssetFlow

        </span>

        <span class="mx-1 text-muted">
            &middot;
        </span>

        <span>

            IT Asset Management Platform

        </span>

    </div>


    <!-- Application environment -->

    <div class="d-flex align-items-center gap-2">

        <i
            class="bi bi-shield-check"
            aria-hidden="true"
        ></i>

        <span>
            Internal Workspace
        </span>

    </div>

</footer>


<!-- =====================================================
     SHARED JAVASCRIPT
====================================================== -->

<!-- Bootstrap JavaScript -->

<script
    src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"
    defer
></script>


<!-- AssetFlow Application JavaScript -->

<script
    src="<?php echo escapeHtml(
        $footerBase . "js/app.js"
    ); ?>"
    defer
></script>