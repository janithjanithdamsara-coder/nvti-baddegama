<?php
/**
 * Master Control Center — System Settings, Feature Switches & Global Broadcast
 * NVTI Baddegama National Diploma Portal
 */

require_once __DIR__ . '/../layouts/header.php';
require_once __DIR__ . '/../layouts/navbar.php';
?>

<div class="app-wrapper">
  <?php require_once __DIR__ . '/../layouts/sidebar.php'; ?>

  <main class="main-content">
    <div class="container-fluid">
      <?= Flash::render() ?>

      <div class="card border-0 shadow-sm rounded-4 mb-4 bg-white">
        <div class="card-body p-4">
          <h3 class="fw-bold text-dark mb-1"><i class="bi bi-gear-wide-connected text-danger me-2"></i>Global System Settings &amp; Switches</h3>
          <p class="text-muted small mb-0">Toggle LMS features on/off, activate Maintenance Mode, adjust institutional rules, or broadcast a global announcement banner.</p>
        </div>
      </div>

      <form action="index.php?page=master_save_settings" method="POST">
        <?= Csrf::field() ?>
        <div class="row g-4">
          <!-- Maintenance & Feature Switches -->
          <div class="col-12 col-lg-6">
            <div class="card border-0 shadow-sm rounded-4 bg-white h-100">
              <div class="card-header bg-white py-3 px-4 border-bottom">
                <h6 class="fw-bold text-dark mb-0"><i class="bi bi-toggles2 text-primary me-2"></i>Feature Switches &amp; Maintenance</h6>
              </div>
              <div class="card-body p-4">
                <div class="form-check form-switch mb-3 p-3 rounded-3 border bg-danger-subtle border-danger-subtle">
                  <input class="form-check-input ms-0 me-2" type="checkbox" name="maintenance_mode" id="swMaint" value="1" <?= ($settings['maintenance_mode'] ?? '0') === '1' ? 'checked' : '' ?>>
                  <label class="form-check-label fw-bold text-danger" for="swMaint">Maintenance Mode (Lock portal for non-Master users)</label>
                  <div class="mt-2">
                    <label class="form-label small fw-semibold text-dark mb-1">Maintenance Notice Message</label>
                    <textarea class="form-control form-control-sm" name="maintenance_message" rows="2"><?= e($settings['maintenance_message'] ?? '') ?></textarea>
                  </div>
                </div>

                <?php
                  $flags = [
                    'allow_registration'       => ['Allow Student Self-Registration', 'When disabled, register page blocks new signups.'],
                    'allow_applications'       => ['Allow Candidate Online Applications Sync', 'Enable/disable candidate applications intake.'],
                    'allow_monitor_attendance' => ['Allow Class Monitor Batch Attendance', 'Pause monitor attendance marking if needed.'],
                    'allow_student_docs'       => ['Allow Student Verification Document Uploads', 'Lock/unlock student certificate uploads.'],
                    'allow_project_edits'      => ['Allow Final Project Uploads &amp; Edits', 'Lock project edits during TVEC Final Viva if needed.'],
                  ];
                ?>
                <?php foreach ($flags as $fk => [$flabel, $fdesc]): ?>
                  <div class="form-check form-switch mb-3 pb-2 border-bottom">
                    <input class="form-check-input" type="checkbox" name="<?= e($fk) ?>" id="sw_<?= e($fk) ?>" value="1" <?= ($settings[$fk] ?? '1') === '1' ? 'checked' : '' ?>>
                    <label class="form-check-label fw-bold text-dark" for="sw_<?= e($fk) ?>"><?= $flabel ?></label>
                    <div class="text-muted small"><?= e($fdesc) ?></div>
                  </div>
                <?php endforeach; ?>
              </div>
            </div>
          </div>

          <!-- Branding, Limits & Broadcast Banner -->
          <div class="col-12 col-lg-6">
            <div class="card border-0 shadow-sm rounded-4 bg-white mb-4">
              <div class="card-header bg-white py-3 px-4 border-bottom">
                <h6 class="fw-bold text-dark mb-0"><i class="bi bi-building-gear text-success me-2"></i>Institute Configuration &amp; Limits</h6>
              </div>
              <div class="card-body p-4">
                <div class="mb-3">
                  <label class="form-label small fw-bold">Institute Display Name</label>
                  <input type="text" class="form-control" name="institute_name" value="<?= e($settings['institute_name'] ?? '') ?>">
                </div>
                <div class="row g-3">
                  <div class="col-6">
                    <label class="form-label small fw-bold">Default Academic Year</label>
                    <input type="text" class="form-control" name="academic_year" value="<?= e($settings['academic_year'] ?? '2026/2027') ?>">
                  </div>
                  <div class="col-6">
                    <label class="form-label small fw-bold">Attendance Benchmark (%)</label>
                    <input type="number" class="form-control" name="attendance_benchmark" min="1" max="100" value="<?= e($settings['attendance_benchmark'] ?? '80') ?>">
                  </div>
                  <div class="col-6">
                    <label class="form-label small fw-bold">Max Study Material (MB)</label>
                    <input type="number" class="form-control" name="max_material_mb" min="1" max="200" value="<?= e($settings['max_material_mb'] ?? '25') ?>">
                  </div>
                  <div class="col-6">
                    <label class="form-label small fw-bold">Max Project ZIP (MB)</label>
                    <input type="number" class="form-control" name="max_project_zip_mb" min="10" max="500" value="<?= e($settings['max_project_zip_mb'] ?? '100') ?>">
                  </div>
                </div>
              </div>
            </div>

            <div class="card border-0 shadow-sm rounded-4 bg-white">
              <div class="card-header bg-white py-3 px-4 border-bottom">
                <h6 class="fw-bold text-dark mb-0"><i class="bi bi-megaphone-fill text-warning me-2"></i>Global Broadcast Banner</h6>
              </div>
              <div class="card-body p-4">
                <div class="form-check form-switch mb-3">
                  <input class="form-check-input" type="checkbox" name="global_banner_enabled" id="swBanner" value="1" <?= ($settings['global_banner_enabled'] ?? '0') === '1' ? 'checked' : '' ?>>
                  <label class="form-check-label fw-bold text-dark" for="swBanner">Show Top Broadcast Banner to All Logged-In Users</label>
                </div>
                <div class="mb-3">
                  <label class="form-label small fw-bold">Banner Style</label>
                  <select class="form-select form-select-sm" name="global_banner_type">
                    <?php foreach (['info' => 'Info (Blue)', 'success' => 'Success (Green)', 'warning' => 'Warning (Amber)', 'danger' => 'Urgent Alert (Red)'] as $bt => $bl): ?>
                      <option value="<?= $bt ?>" <?= ($settings['global_banner_type'] ?? 'info') === $bt ? 'selected' : '' ?>><?= $bl ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div class="mb-0">
                  <label class="form-label small fw-bold">Broadcast Message</label>
                  <textarea class="form-control form-control-sm" name="global_banner_text" rows="2" placeholder="e.g., Final TVEC CBT Assessments begin next Monday at 09:00 AM!"><?= e($settings['global_banner_text'] ?? '') ?></textarea>
                </div>
              </div>
            </div>
          </div>

          <!-- Seasonal Themes, Navbar Effects & Appearance -->
          <div class="col-12">
            <div class="card border-0 shadow-sm rounded-4 bg-white">
              <div class="card-header bg-white py-3 px-4 border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div>
                  <h6 class="fw-bold text-dark mb-0"><i class="bi bi-snow text-info me-2"></i>Seasonal Themes, Festive Navbar &amp; Appearance</h6>
                  <small class="text-muted">Activate snowfall, festive navbar garland/lights, and optional greeting popups for special seasons.</small>
                </div>
                <span class="badge bg-info-subtle text-info border border-info-subtle rounded-pill px-3 py-1 fw-bold">
                  Active: <?= e(MasterManager::getAvailableSeasons()[$settings['seasonal_theme'] ?? 'none']['label'] ?? 'Off') ?>
                </span>
              </div>
              <div class="card-body p-4">
                <div class="row g-4">
                  <div class="col-12 col-lg-7">
                    <label class="form-label small fw-bold text-dark mb-2">Active Seasonal Theme</label>
                    <div class="row g-2.5 mb-3">
                      <?php
                        $activeSeasonVal = $settings['seasonal_theme'] ?? 'none';
                        foreach (MasterManager::getAvailableSeasons() as $sKey => $sMeta):
                          $isSel = ($activeSeasonVal === $sKey);
                      ?>
                        <div class="col-12 col-sm-6">
                          <label class="d-flex align-items-start gap-2.5 p-3 rounded-3 border h-100 <?= $isSel ? 'border-danger bg-danger-subtle bg-opacity-25' : 'bg-light bg-opacity-50' ?>" style="cursor: pointer;">
                            <input class="form-check-input mt-1 flex-shrink-0" type="radio" name="seasonal_theme" value="<?= e($sKey) ?>" <?= $isSel ? 'checked' : '' ?>>
                            <div>
                              <div class="fw-bold text-dark small"><i class="bi <?= e($sMeta['icon']) ?> me-1 text-danger"></i><?= e($sMeta['label']) ?></div>
                              <div class="text-muted" style="font-size: 0.76rem;"><?= e($sMeta['desc']) ?></div>
                            </div>
                          </label>
                        </div>
                      <?php endforeach; ?>
                    </div>

                    <div class="row g-3">
                      <div class="col-12 col-sm-6">
                        <label class="form-label small fw-bold">Where to Display Seasonal Effects</label>
                        <select class="form-select form-select-sm" name="seasonal_scope">
                          <option value="all" <?= ($settings['seasonal_scope'] ?? 'all') === 'all' ? 'selected' : '' ?>>All Pages (Public Home + All Portals)</option>
                          <option value="public_only" <?= ($settings['seasonal_scope'] ?? 'all') === 'public_only' ? 'selected' : '' ?>>Public Pages Only (Home, Login, Register)</option>
                        </select>
                      </div>
                      <div class="col-12 col-sm-6">
                        <label class="form-label small fw-bold">Default Light / Dark Mode (New Visitors)</label>
                        <select class="form-select form-select-sm" name="default_color_mode">
                          <option value="light" <?= ($settings['default_color_mode'] ?? 'light') === 'light' ? 'selected' : '' ?>>Light Mode (Default)</option>
                          <option value="dark" <?= ($settings['default_color_mode'] ?? 'light') === 'dark' ? 'selected' : '' ?>>Dark Mode</option>
                        </select>
                        <small class="text-muted" style="font-size: 0.72rem;">Users can always switch Light/Dark anytime via the navbar toggle.</small>
                      </div>
                    </div>
                  </div>

                  <div class="col-12 col-lg-5">
                    <div class="p-3 rounded-3 border bg-light bg-opacity-50 h-100">
                      <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" name="seasonal_popup_enabled" id="swSeasonalPopup" value="1" <?= ($settings['seasonal_popup_enabled'] ?? '0') === '1' ? 'checked' : '' ?>>
                        <label class="form-check-label fw-bold text-dark small" for="swSeasonalPopup">Show Dismissible Seasonal Greeting Popup</label>
                      </div>
                      <div class="mb-3">
                        <label class="form-label small fw-bold">Popup Heading</label>
                        <input type="text" class="form-control form-control-sm" name="seasonal_popup_title" value="<?= e($settings['seasonal_popup_title'] ?? '') ?>" placeholder="Season's Greetings from NVTI Baddegama!">
                      </div>
                      <div class="mb-0">
                        <label class="form-label small fw-bold">Popup Message</label>
                        <textarea class="form-control form-control-sm" name="seasonal_popup_message" rows="3" placeholder="Write a warm festive message or intake announcement..."><?= e($settings['seasonal_popup_message'] ?? '') ?></textarea>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>

        <div class="mt-4 text-end">
          <button type="submit" class="btn btn-danger rounded-pill px-5 py-2.5 fw-bold shadow-sm" style="background: #7A1418; border-color: #7A1418;">
            <i class="bi bi-check2-circle me-1"></i> Save All System Settings
          </button>
        </div>
      </form>
    </div>
  </main>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
