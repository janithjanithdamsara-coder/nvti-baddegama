<?php
/**
 * Header Layout Template
 */
require_once __DIR__ . '/../../../config/config.php';
require_once __DIR__ . '/../../Helpers/Auth.php';
require_once __DIR__ . '/../../Helpers/Sanitizer.php';
require_once __DIR__ . '/../../Helpers/Csrf.php';
require_once __DIR__ . '/../../Helpers/Flash.php';
require_once __DIR__ . '/../../Helpers/MasterManager.php';

$pageTitle = $pageTitle ?? APP_NAME;
$currentPageName = $_GET['page'] ?? 'home';
$isPublicPage = in_array($currentPageName, ['home', 'login', 'register', 'activate', 'forgot_password']);
$isStudentPortal = Auth::check() && Auth::role() === 'student' && !$isPublicPage && MasterManager::isEnabled('allow_student_chat', true);
$bodyClass = (Auth::check() && !$isPublicPage) ? 'portal-body' : '';
if ($isStudentPortal && $currentPageName !== 'student_chat') {
    $bodyClass .= ' has-student-chat';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?> | <?= APP_NAME ?></title>
  <script>
    (function () {
      try {
        var t = localStorage.getItem('nvti_theme') === 'dark' ? 'dark' : 'light';
        document.documentElement.setAttribute('data-theme', t);
        document.documentElement.setAttribute('data-bs-theme', t);
      } catch (e) {
        document.documentElement.setAttribute('data-theme', 'light');
        document.documentElement.setAttribute('data-bs-theme', 'light');
      }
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
  <!-- Footer, Back-to-Top & Public Toast Styles -->
  <link rel="stylesheet" href="assets/css/themes-seasonal.css?v=<?= file_exists(__DIR__ . '/../../../assets/css/themes-seasonal.css') ? filemtime(__DIR__ . '/../../../assets/css/themes-seasonal.css') : time() ?>">
  <?php if ($isStudentPortal): ?>
  <!-- Student-Only Hybrid Inline Chat Styles -->
  <link rel="stylesheet" href="assets/css/chat.css?v=<?= file_exists(__DIR__ . '/../../../assets/css/chat.css') ? filemtime(__DIR__ . '/../../../assets/css/chat.css') : time() ?>">
  <?php endif; ?>
  <?php if (in_array($currentPageName, ['quiz_manage', 'quiz_builder', 'quiz_responses', 'student_quizzes', 'quiz_take', 'quiz_result'], true)): ?>
  <!-- Online MCQ & CBT Quiz Styles -->
  <link rel="stylesheet" href="assets/css/quiz.css?v=<?= file_exists(__DIR__ . '/../../../assets/css/quiz.css') ? filemtime(__DIR__ . '/../../../assets/css/quiz.css') : time() ?>">
  <?php endif; ?>
  <!-- Balanced Dark Mode & Theme Toggle Styles (Loaded Last) -->
  <link rel="stylesheet" href="assets/css/dark-mode.css?v=<?= file_exists(__DIR__ . '/../../../assets/css/dark-mode.css') ? filemtime(__DIR__ . '/../../../assets/css/dark-mode.css') : time() ?>">
  <style>
    body { font-family: 'Plus Jakarta Sans', sans-serif; }
  </style>
</head>
<body class="<?= $bodyClass ?>">
