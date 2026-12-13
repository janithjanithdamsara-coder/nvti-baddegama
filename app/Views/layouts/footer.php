<footer class="app-footer mt-auto py-3 bg-white border-top">
  <div class="container-fluid px-3 px-md-4">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-2 text-center text-md-start small text-muted">
      <div>
        <strong><?= APP_NAME ?></strong> &copy; <?= date('Y') ?> &bull; NVTI Baddegama ICT NVQ Level 5 Diploma Project
      </div>
      <div class="d-flex flex-wrap align-items-center justify-content-center gap-2 gap-sm-3">
        <span class="badge bg-success-subtle text-success border border-success-subtle">
          <i class="bi bi-shield-check me-1"></i> CSRF &amp; SQL Injection Protected
        </span>
        <span class="text-muted">Server Time: <?= date('Y-m-d H:i') ?></span>
      </div>
    </div>
  </div>
</footer>

<?php if (!empty($seasonalCfg['active_here'])): ?>
  <!-- Full-Viewport Seasonal Particle Canvas -->
  <canvas id="nvtiSeasonalCanvas" aria-hidden="true"></canvas>

  <?php if (!empty($seasonalCfg['popup_enabled'])): ?>
    <?php
      $popupHash = substr(md5(($seasonalCfg['theme'] ?? '') . '|' . ($seasonalCfg['popup_title'] ?? '') . '|' . ($seasonalCfg['popup_message'] ?? '')), 0, 10);
      $popupBadgeIcon = match ($seasonalCfg['theme'] ?? '') {
          'christmas' => 'bi-snow',
          'new_year'  => 'bi-stars',
          'avurudu'   => 'bi-brightness-high-fill',
          'vesak'     => 'bi-lamp-fill',
          default     => 'bi-stars'
      };
    ?>
    <div id="nvtiSeasonalPopup" class="nvti-seasonal-popup-backdrop" data-popup-key="<?= e($popupHash) ?>" role="dialog" aria-modal="true" aria-labelledby="nvtiSeasonalPopupTitle">
      <div class="nvti-seasonal-popup-card">
        <div class="nvti-seasonal-popup-hero">
          <button type="button" class="btn-close btn-close-white position-absolute top-0 end-0 m-3" data-close-seasonal-popup aria-label="Close seasonal message"></button>
          <div class="rounded-circle bg-white bg-opacity-25 d-inline-flex align-items-center justify-content-center mb-2" style="width: 54px; height: 54px;">
            <i class="bi <?= e($popupBadgeIcon) ?> fs-3 text-warning"></i>
          </div>
          <div class="small text-uppercase fw-bold text-warning tracking-wide" style="letter-spacing: 0.08em;">NVTI Baddegama &bull; ICT NVQ Level 5</div>
          <h5 id="nvtiSeasonalPopupTitle" class="fw-bold mb-0 mt-1"><?= e($seasonalCfg['popup_title'] ?: "Season's Greetings!") ?></h5>
        </div>
        <div class="p-4 text-center">
          <p class="small text-secondary mb-4"><?= nl2br(e($seasonalCfg['popup_message'] ?? '')) ?></p>
          <button type="button" class="btn btn-danger rounded-pill px-4 fw-bold" style="background: #7A1418; border-color: #7A1418;" data-close-seasonal-popup>
            Continue to Portal
          </button>
        </div>
      </div>
    </div>
  <?php endif; ?>
<?php endif; ?>

<!-- Bootstrap 5 JS Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<!-- Custom App JS (with cache busting) -->
<script src="assets/js/app.js?v=<?= file_exists(__DIR__ . '/../../../assets/js/app.js') ? filemtime(__DIR__ . '/../../../assets/js/app.js') : time() ?>"></script>
<!-- Light/Dark Theme & Seasonal Effects Engine -->
<script src="assets/js/theme-seasonal.js?v=<?= file_exists(__DIR__ . '/../../../assets/js/theme-seasonal.js') ? filemtime(__DIR__ . '/../../../assets/js/theme-seasonal.js') : time() ?>"></script>
<script>
  if (typeof lucide !== 'undefined' && lucide.createIcons) {
    lucide.createIcons();
  }
</script>
</body>
</html>
