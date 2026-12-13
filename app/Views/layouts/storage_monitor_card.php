<?php
/**
 * Reusable Live VPS & Website Storage Monitor Widget
 * Displays VPS Total / Used / Free Disk, Website + Database Footprint,
 * Stacked Disk Gauge, Health Alert, Upload Breakdown & Capacity Estimator.
 *
 * Expected variables:
 *   - array $storageSummary  (from MasterManager::getServerStorageSummary())
 *   - bool  $showMasterLinks (default false; true on Master views or when role === 'master')
 *   - bool  $showFolderBars  (default true; set false on master_storage which has its own full card)
 */

if (empty($storageSummary) || !is_array($storageSummary)) {
    return;
}

$ss = $storageSummary;
$showMasterLinks = $showMasterLinks ?? (Auth::role() === 'master');
$showFolderBars  = $showFolderBars ?? true;

$cap = $ss['capacity'] ?? [];
$uploadsFolders = $ss['uploads']['folders'] ?? [];

// Ensure tiny positive segments remain faintly visible while never exceeding 100%
$segUploads = $ss['pct_uploads'] > 0 ? max(0.8, (float)$ss['pct_uploads']) : 0.0;
$segWebCore = $ss['pct_web_core'] > 0 ? max(0.8, (float)$ss['pct_web_core']) : 0.0;
$segDb      = $ss['pct_db'] > 0 ? max(0.5, (float)$ss['pct_db']) : 0.0;
$segOs      = max(0.0, min(100.0 - ($segUploads + $segWebCore + $segDb), (float)$ss['pct_os_other']));
?>

<div class="card border-0 shadow-sm rounded-4 bg-white mb-4 overflow-hidden">
  <!-- Header -->
  <div class="card-header bg-white py-3 px-4 border-bottom d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-2">
    <div class="d-flex align-items-center gap-2 flex-wrap">
      <div class="rounded-3 d-inline-flex align-items-center justify-content-center" style="width: 36px; height: 36px; background: #fef2f2; color: #7A1418;">
        <i class="bi bi-hdd-stack-fill fs-5"></i>
      </div>
      <div>
        <h6 class="fw-bold text-dark mb-0">Live VPS &amp; Website Storage Monitor</h6>
        <small class="text-muted">Real-time server disk capacity, LMS website footprint, MySQL DB &amp; remaining upload space</small>
      </div>
    </div>

    <div class="d-flex align-items-center gap-2 flex-wrap">
      <span class="badge border rounded-pill px-3 py-1.5 fw-bold <?= e($ss['health_badge']) ?>">
        <i class="bi <?= $ss['health_status'] === 'healthy' ? 'bi-check-circle-fill' : 'bi-exclamation-triangle-fill' ?> me-1"></i>
        <?= e($ss['health_label']) ?> (<?= number_format((float)$ss['disk_used_pct'], 1) ?>% Used)
      </span>
      <?php if ($showMasterLinks && (($_GET['page'] ?? '') !== 'master_storage')): ?>
        <a href="index.php?page=master_storage" class="btn btn-sm btn-outline-danger rounded-pill px-3 fw-semibold">
          <i class="bi bi-tools me-1"></i> Manage Storage &amp; Backups
        </a>
      <?php endif; ?>
    </div>
  </div>

  <div class="card-body p-4">
    <!-- Automatic Threshold Alert Banner -->
    <?php if (!empty($ss['health_alert'])): ?>
      <div class="alert <?= $ss['health_status'] === 'critical' ? 'alert-danger' : 'alert-warning' ?> border-0 rounded-3 d-flex align-items-center gap-2 py-2.5 px-3 mb-4 small fw-semibold">
        <i class="bi bi-exclamation-octagon-fill fs-5 flex-shrink-0"></i>
        <div><?= e($ss['health_alert']) ?></div>
      </div>
    <?php endif; ?>

    <!-- 4 Key Storage KPI Tiles -->
    <div class="row g-3 mb-4">
      <div class="col-6 col-xl-3">
        <div class="p-3 rounded-3 border bg-light bg-opacity-50 h-100">
          <div class="d-flex align-items-center justify-content-between mb-1">
            <span class="text-muted small fw-semibold">VPS Total Disk</span>
            <i class="bi bi-server text-secondary"></i>
          </div>
          <div class="h4 fw-bold text-dark mb-0 font-monospace"><?= e(MasterManager::formatBytes($ss['disk_total'])) ?></div>
          <small class="text-muted">Server Storage Partition</small>
        </div>
      </div>

      <div class="col-6 col-xl-3">
        <div class="p-3 rounded-3 border bg-light bg-opacity-50 h-100">
          <div class="d-flex align-items-center justify-content-between mb-1">
            <span class="text-muted small fw-semibold">VPS Total Used</span>
            <i class="bi bi-pie-chart-fill text-primary"></i>
          </div>
          <div class="h4 fw-bold text-dark mb-0 font-monospace">
            <?= e(MasterManager::formatBytes($ss['disk_used'])) ?>
            <span class="fs-6 fw-semibold text-muted">(<?= number_format((float)$ss['disk_used_pct'], 1) ?>%)</span>
          </div>
          <small class="text-muted">OS/System: <?= e(MasterManager::formatBytes($ss['os_other_bytes'])) ?></small>
        </div>
      </div>

      <div class="col-6 col-xl-3">
        <div class="p-3 rounded-3 border h-100" style="background: #fff8f8; border-color: #fecaca !important;">
          <div class="d-flex align-items-center justify-content-between mb-1">
            <span class="small fw-semibold" style="color: #7A1418;">LMS Website + DB</span>
            <i class="bi bi-globe2" style="color: #7A1418;"></i>
          </div>
          <div class="h4 fw-bold mb-0 font-monospace" style="color: #7A1418;"><?= e(MasterManager::formatBytes($ss['portal_combined_bytes'])) ?></div>
          <small class="text-muted d-block">
            Uploads: <strong><?= e(MasterManager::formatBytes($ss['web_uploads_bytes'])) ?></strong> &bull;
            DB: <strong><?= e(MasterManager::formatBytes($ss['db_bytes'])) ?></strong>
          </small>
        </div>
      </div>

      <div class="col-6 col-xl-3">
        <div class="p-3 rounded-3 border h-100" style="background: #f0fdf4; border-color: #bbf7d0 !important;">
          <div class="d-flex align-items-center justify-content-between mb-1">
            <span class="text-success small fw-semibold">Available / Free Space</span>
            <i class="bi bi-cloud-check-fill text-success"></i>
          </div>
          <div class="h4 fw-bold text-success mb-0 font-monospace">
            <?= e(MasterManager::formatBytes($ss['disk_free'])) ?>
            <span class="fs-6 fw-semibold">(<?= number_format((float)$ss['disk_free_pct'], 1) ?>%)</span>
          </div>
          <small class="text-muted">Usable (1 GB buffer): <strong><?= e(MasterManager::formatBytes($cap['usable_free_bytes'] ?? 0)) ?></strong></small>
        </div>
      </div>
    </div>

    <!-- Stacked Visual VPS Disk Usage Bar -->
    <div class="mb-4">
      <div class="d-flex justify-content-between align-items-center small mb-1.5 flex-wrap gap-1">
        <span class="fw-bold text-dark">VPS Disk Allocation Breakdown</span>
        <span class="text-muted font-monospace">
          Used <?= e(MasterManager::formatBytes($ss['disk_used'])) ?> / <?= e(MasterManager::formatBytes($ss['disk_total'])) ?>
          &bull; <strong class="text-success"><?= e(MasterManager::formatBytes($ss['disk_free'])) ?> Remaining</strong>
        </span>
      </div>

      <div class="progress rounded-pill bg-light border" style="height: 14px; overflow: hidden;">
        <?php if ($segUploads > 0): ?>
          <div class="progress-bar" role="progressbar" style="width: <?= $segUploads ?>%; background-color: #7A1418;"
               title="LMS Uploads: <?= e(MasterManager::formatBytes($ss['web_uploads_bytes'])) ?>"></div>
        <?php endif; ?>
        <?php if ($segWebCore > 0): ?>
          <div class="progress-bar" role="progressbar" style="width: <?= $segWebCore ?>%; background-color: #2563eb;"
               title="Website Code & Assets: <?= e(MasterManager::formatBytes($ss['web_core_bytes'] + $ss['web_git_bytes'])) ?>"></div>
        <?php endif; ?>
        <?php if ($segDb > 0): ?>
          <div class="progress-bar" role="progressbar" style="width: <?= $segDb ?>%; background-color: #7c3aed;"
               title="MySQL Database: <?= e(MasterManager::formatBytes($ss['db_bytes'])) ?>"></div>
        <?php endif; ?>
        <?php if ($segOs > 0): ?>
          <div class="progress-bar" role="progressbar" style="width: <?= $segOs ?>%; background-color: #94a3b8;"
               title="VPS OS & System: <?= e(MasterManager::formatBytes($ss['os_other_bytes'])) ?>"></div>
        <?php endif; ?>
      </div>

      <!-- Legend -->
      <div class="d-flex flex-wrap gap-3 mt-2 small text-muted">
        <span class="d-inline-flex align-items-center gap-1.5">
          <span class="rounded-circle d-inline-block" style="width: 10px; height: 10px; background: #7A1418;"></span>
          LMS Uploads: <strong class="text-dark"><?= e(MasterManager::formatBytes($ss['web_uploads_bytes'])) ?></strong>
        </span>
        <span class="d-inline-flex align-items-center gap-1.5">
          <span class="rounded-circle d-inline-block" style="width: 10px; height: 10px; background: #2563eb;"></span>
          Web Code &amp; Assets: <strong class="text-dark"><?= e(MasterManager::formatBytes($ss['web_core_bytes'] + $ss['web_git_bytes'])) ?></strong>
        </span>
        <span class="d-inline-flex align-items-center gap-1.5">
          <span class="rounded-circle d-inline-block" style="width: 10px; height: 10px; background: #7c3aed;"></span>
          MySQL DB: <strong class="text-dark"><?= e(MasterManager::formatBytes($ss['db_bytes'])) ?></strong>
        </span>
        <span class="d-inline-flex align-items-center gap-1.5">
          <span class="rounded-circle d-inline-block" style="width: 10px; height: 10px; background: #94a3b8;"></span>
          VPS OS / System: <strong class="text-dark"><?= e(MasterManager::formatBytes($ss['os_other_bytes'])) ?></strong>
        </span>
        <span class="d-inline-flex align-items-center gap-1.5">
          <span class="rounded-circle d-inline-block border bg-light" style="width: 10px; height: 10px;"></span>
          Free Space: <strong class="text-success"><?= e(MasterManager::formatBytes($ss['disk_free'])) ?></strong>
        </span>
      </div>
    </div>

    <!-- Remaining Upload Capacity Estimator -->
    <div class="p-3 rounded-3 border bg-light bg-opacity-75 <?= $showFolderBars ? 'mb-4' : 'mb-0' ?>">
      <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-2 mb-2.5">
        <div class="small fw-bold text-dark">
          <i class="bi bi-speedometer2 text-success me-1"></i>
          Estimated Remaining Upload Capacity
          <span class="text-muted fw-normal">(reserving 1 GB OS safety buffer)</span>
        </div>
        <span class="badge bg-white text-dark border rounded-pill font-monospace">
          Usable Free: <?= e(MasterManager::formatBytes($cap['usable_free_bytes'] ?? 0)) ?>
        </span>
      </div>
      <div class="row g-2.5">
        <div class="col-12 col-md-4">
          <div class="bg-white rounded-3 border p-2.5 d-flex align-items-center gap-2.5 h-100">
            <div class="rounded-2 p-2 d-flex align-items-center justify-content-center" style="background: #fef2f2; color: #7A1418;">
              <i class="bi bi-file-earmark-zip-fill fs-5"></i>
            </div>
            <div>
              <div class="fw-bold text-dark lh-sm">~<?= number_format((int)($cap['est_projects'] ?? 0)) ?> Projects</div>
              <small class="text-muted">at <?= (int)($cap['project_zip_mb'] ?? 100) ?> MB max ZIP each</small>
            </div>
          </div>
        </div>
        <div class="col-12 col-md-4">
          <div class="bg-white rounded-3 border p-2.5 d-flex align-items-center gap-2.5 h-100">
            <div class="rounded-2 p-2 bg-primary-subtle text-primary d-flex align-items-center justify-content-center">
              <i class="bi bi-file-earmark-slides-fill fs-5"></i>
            </div>
            <div>
              <div class="fw-bold text-dark lh-sm">~<?= number_format((int)($cap['est_materials_10mb'] ?? 0)) ?> Notes / Slides</div>
              <small class="text-muted">at 10 MB avg file size</small>
            </div>
          </div>
        </div>
        <div class="col-12 col-md-4">
          <div class="bg-white rounded-3 border p-2.5 d-flex align-items-center gap-2.5 h-100">
            <div class="rounded-2 p-2 bg-success-subtle text-success d-flex align-items-center justify-content-center">
              <i class="bi bi-file-earmark-check-fill fs-5"></i>
            </div>
            <div>
              <div class="fw-bold text-dark lh-sm">~<?= number_format((int)($cap['est_docs_2mb'] ?? 0)) ?> Student Docs</div>
              <small class="text-muted">at 2 MB avg PDF/photo</small>
            </div>
          </div>
        </div>
      </div>
    </div>

    <?php if ($showFolderBars && !empty($uploadsFolders)): ?>
      <!-- Compact Portal Upload Categories Breakdown -->
      <div>
        <div class="d-flex justify-content-between align-items-center small mb-2">
          <span class="fw-bold text-dark">Portal Uploaded Files Breakdown</span>
          <span class="text-muted font-monospace">
            <?= e(MasterManager::formatBytes($ss['uploads']['total_bytes'] ?? 0)) ?>
            (<?= number_format((int)($ss['uploads']['total_files'] ?? 0)) ?> files)
          </span>
        </div>
        <div class="row g-2">
          <?php
            $uTotal = max(1, (int)($ss['uploads']['total_bytes'] ?? 0));
            foreach ($uploadsFolders as $uf):
              $uPct = round(((int)$uf['bytes'] / $uTotal) * 100, 1);
          ?>
            <div class="col-12 col-md-6 col-xl-4">
              <div class="p-2.5 rounded-3 border bg-white h-100">
                <div class="d-flex justify-content-between align-items-center small mb-1 gap-2">
                  <span class="fw-semibold text-dark text-truncate" title="<?= e($uf['label']) ?>"><?= e($uf['label']) ?></span>
                  <span class="text-muted font-monospace flex-shrink-0"><?= e(MasterManager::formatBytes($uf['bytes'])) ?></span>
                </div>
                <div class="progress" style="height: 6px; border-radius: 999px;">
                  <div class="progress-bar" style="width: <?= $uf['bytes'] > 0 ? max(3, $uPct) : 0 ?>%; background-color: <?= e($uf['color']) ?>;"></div>
                </div>
                <div class="d-flex justify-content-between text-muted mt-1" style="font-size: 0.72rem;">
                  <span><?= number_format((int)$uf['files']) ?> file(s)</span>
                  <span><?= $uPct ?>% of uploads</span>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endif; ?>
  </div>
</div>
