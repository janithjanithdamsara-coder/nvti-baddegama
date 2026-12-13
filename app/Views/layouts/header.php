<?php
/**
 * Header Layout Template
 */
require_once __DIR__ . '/../../../config/config.php';
require_once __DIR__ . '/../../Helpers/Auth.php';
require_once __DIR__ . '/../../Helpers/Sanitizer.php';
require_once __DIR__ . '/../../Helpers/Csrf.php';
require_once __DIR__ . '/../../Helpers/Flash.php';
if (file_exists(__DIR__ . '/../../Helpers/MasterManager.php')) {
    require_once __DIR__ . '/../../Helpers/MasterManager.php';
}

$pageTitle = $pageTitle ?? APP_NAME;
$isPublicPage = in_array($_GET['page'] ?? 'home', ['home', 'login', 'register', 'activate', 'forgot_password']);
$bodyClass = (Auth::check() && !$isPublicPage) ? 'portal-body' : '';

$seasonalCfg = class_exists('MasterManager')
    ? MasterManager::getActiveSeasonalConfig($isPublicPage)
    : ['theme' => 'none', 'active_here' => false, 'popup_enabled' => false, 'popup_title' => '', 'popup_message' => '', 'default_color_mode' => 'light'];
$defaultColorMode = $seasonalCfg['default_color_mode'] ?? 'light';
?>
<!DOCTYPE html>
<html lang="en" data-theme="<?= e($defaultColorMode) ?>" data-bs-theme="<?= e($defaultColorMode) ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?> | <?= APP_NAME ?></title>
  <!-- Zero-Flash Light/Dark Mode & Seasonal Pause Restore -->
  <script>
    (function () {
      try {
        var saved = localStorage.getItem('nvti_theme');
        var theme = (saved === 'dark' || saved === 'light') ? saved : '<?= e($defaultColorMode) ?>';
        document.documentElement.setAttribute('data-theme', theme);
        document.documentElement.setAttribute('data-bs-theme', theme);
        if (localStorage.getItem('nvti_fx_paused') === '1') {
          document.documentElement.setAttribute('data-fx-paused', '1');
        }
      } catch (e) {}
    })();
  </script>
  
  <!-- Bootstrap 5 CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- Bootstrap Icons -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <!-- Google Fonts Inter -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <!-- Lucide Icons Library -->
  <script src="assets/js/lucide.min.js"></script>
  <!-- Custom Styles (with cache busting) -->
  <link rel="stylesheet" href="assets/css/custom.css?v=<?= file_exists(__DIR__ . '/../../../assets/css/custom.css') ? filemtime(__DIR__ . '/../../../assets/css/custom.css') : time() ?>">
  <!-- Light/Dark Theme & Seasonal Effects Styles -->
  <link rel="stylesheet" href="assets/css/themes-seasonal.css?v=<?= file_exists(__DIR__ . '/../../../assets/css/themes-seasonal.css') ? filemtime(__DIR__ . '/../../../assets/css/themes-seasonal.css') : time() ?>">
  <style>
    body { font-family: 'Plus Jakarta Sans', sans-serif; }
  </style>
</head>
<body class="<?= $bodyClass ?>"
      data-season="<?= e($seasonalCfg['theme'] ?? 'none') ?>"
      data-season-active="<?= !empty($seasonalCfg['active_here']) ? '1' : '0' ?>">
