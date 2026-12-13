<?php
/**
 * Shared Light/Dark Theme Switcher Script
 * Included by both layouts/footer.php and public home.php
 */
?>
<!-- Light/Dark Theme Switcher -->
<script src="assets/js/theme-seasonal.js?v=<?= file_exists(__DIR__ . '/../../../assets/js/theme-seasonal.js') ? filemtime(__DIR__ . '/../../../assets/js/theme-seasonal.js') : time() ?>"></script>
