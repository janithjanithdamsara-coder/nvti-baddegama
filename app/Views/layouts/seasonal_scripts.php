<?php
/**
 * Shared Seasonal Particle Canvas, Optional Greeting Popup & Theme/Effects JS
 * Included by both layouts/footer.php and public home.php
 */
if (!empty($seasonalCfg['active_here'])): ?>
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

<!-- Light/Dark Theme & Seasonal Effects Engine -->
<script src="assets/js/theme-seasonal.js?v=<?= file_exists(__DIR__ . '/../../../assets/js/theme-seasonal.js') ? filemtime(__DIR__ . '/../../../assets/js/theme-seasonal.js') : time() ?>"></script>
