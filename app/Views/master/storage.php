<?php
/**
 * Master Control Center — Storage Breakdown, Orphan Cleanup, Server Health & Backups
 * NVTI Baddegama National Diploma Portal
 */

require_once __DIR__ . '/../layouts/header.php';
require_once __DIR__ . '/../layouts/navbar.php';

$orphanBytes = 0;
foreach ($orphans as $o) {
    $orphanBytes += (int)$o['size'];
}
?>

<div class="app-wrapper">
  <?php require_once __DIR__ . '/../layouts/sidebar.php'; ?>

  <main class="main-content">
    <div class="container-fluid">
      <?= Flash::render() ?>

      <div class="card border-0 shadow-sm rounded-4 mb-4 bg-white">
        <div class="card-body p-4 d-flex flex-column flex-lg-row justify-content-between align-items-start align-items-lg-center gap-3">
          <div>
            <h3 class="fw-bold text-dark mb-1"><i class="bi bi-hdd-stack-fill text-danger me-2"></i>Storage, Health &amp; Backup Center</h3>
            <p class="text-muted small mb-0">Inspect upload storage, purge orphaned files, verify server PHP limits, and download 1-click backups.</p>
          </div>
          <div class="d-flex flex-wrap gap-2">
            <a href="index.php?page=master_backup_db" class="btn btn-primary btn-sm rounded-pill px-3.5 fw-bold">
              <i class="bi bi-database-down me-1"></i> Download SQL Backup
            </a>
            <?php if ($serverHealth['zip_extension']): ?>
              <a href="index.php?page=master_backup_full" class="btn btn-danger btn-sm rounded-pill px-3.5 fw-bold" style="background: #7A1418; border-color: #7A1418;">
                <i class="bi bi-file-earmark-zip-fill me-1"></i> Full Backup ZIP (SQL + Uploads)
              </a>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <!-- Full VPS Disk, Website Footprint & Capacity Gauge -->
      <?php
        $showMasterLinks = true;
        $showFolderBars = false;
        require __DIR__ . '/../layouts/storage_monitor_card.php';
      ?>

      <div class="row g-4 mb-4">
        <!-- Storage Breakdown -->
        <div class="col-12 col-lg-7">
          <div class="card border-0 shadow-sm rounded-4 bg-white h-100">
            <div class="card-header bg-white py-3 px-4 border-bottom d-flex justify-content-between align-items-center">
              <h6 class="fw-bold text-dark mb-0"><i class="bi bi-pie-chart-fill text-primary me-2"></i>Storage Usage Breakdown</h6>
              <span class="badge bg-light text-dark border rounded-pill px-3 py-1 fw-bold">
                Total: <?= e(MasterManager::formatBytes($storage['total_bytes'])) ?> (<?= number_format($storage['total_files']) ?> files)
              </span>
            </div>
            <div class="card-body p-4">
              <?php
                $totalB = max(1, $storage['total_bytes']);
                foreach ($storage['folders'] as $f):
                  $pct = round(($f['bytes'] / $totalB) * 100, 1);
              ?>
                <div class="mb-3">
                  <div class="d-flex justify-content-between align-items-center small mb-1">
                    <span class="fw-bold text-dark"><?= e($f['label']) ?></span>
                    <span class="text-muted font-monospace"><?= e(MasterManager::formatBytes($f['bytes'])) ?> (<?= (int)$f['files'] ?> files &bull; <?= $pct ?>%)</span>
                  </div>
                  <div class="progress" style="height: 8px; border-radius: 999px;">
                    <div class="progress-bar" style="width: <?= max(2, $pct) ?>%; background-color: <?= e($f['color']) ?>;"></div>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          </div>
        </div>

        <!-- Server & PHP Health -->
        <div class="col-12 col-lg-5">
          <div class="card border-0 shadow-sm rounded-4 bg-white h-100">
            <div class="card-header bg-white py-3 px-4 border-bottom">
              <h6 class="fw-bold text-dark mb-0"><i class="bi bi-cpu-fill text-success me-2"></i>Server &amp; PHP Diagnostics</h6>
            </div>
            <div class="card-body p-4">
              <table class="table table-sm mb-0 small">
                <tbody>
                  <tr><th class="text-muted">PHP Version</th><td class="text-end font-monospace fw-bold"><?= e($serverHealth['php_version']) ?> (<?= e($serverHealth['os_family']) ?>)</td></tr>
                  <tr><th class="text-muted">Database Engine</th><td class="text-end font-monospace fw-bold"><?= e($serverHealth['db_version']) ?></td></tr>
                  <tr><th class="text-muted">Database Size</th><td class="text-end font-monospace fw-bold text-primary"><?= e($serverHealth['db_size']) ?></td></tr>
                  <tr><th class="text-muted">upload_max_filesize</th><td class="text-end font-monospace fw-bold"><?= e($serverHealth['upload_max_filesize']) ?></td></tr>
                  <tr><th class="text-muted">post_max_size</th><td class="text-end font-monospace fw-bold"><?= e($serverHealth['post_max_size']) ?></td></tr>
                  <tr><th class="text-muted">memory_limit</th><td class="text-end font-monospace fw-bold"><?= e($serverHealth['memory_limit']) ?></td></tr>
                  <tr><th class="text-muted">max_execution_time</th><td class="text-end font-monospace fw-bold"><?= e($serverHealth['max_execution_time']) ?>s</td></tr>
                  <tr><th class="text-muted">ZipArchive Extension</th><td class="text-end"><?= $serverHealth['zip_extension'] ? '<span class="badge bg-success-subtle text-success">Enabled</span>' : '<span class="badge bg-danger-subtle text-danger">Disabled</span>' ?></td></tr>
                  <tr><th class="text-muted">Server Disk Free</th><td class="text-end font-monospace fw-bold"><?= e($serverHealth['disk_free']) ?> / <?= e($serverHealth['disk_total']) ?></td></tr>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>

      <!-- Deep Analytics: Top 10 Largest Files & MySQL Table Sizes -->
      <div class="row g-4 mb-4">
        <div class="col-12 col-lg-7">
          <div class="card border-0 shadow-sm rounded-4 bg-white h-100 overflow-hidden">
            <div class="card-header bg-white py-3 px-4 border-bottom d-flex justify-content-between align-items-center">
              <h6 class="fw-bold text-dark mb-0"><i class="bi bi-file-earmark-bar-graph-fill text-danger me-2"></i>Top 10 Largest Files on Portal</h6>
              <small class="text-muted">Uploads &amp; Website Media</small>
            </div>
            <div class="table-responsive">
              <table class="table table-sm table-hover align-middle mb-0 small">
                <thead class="table-light">
                  <tr>
                    <th class="ps-4">Category</th>
                    <th>Filename</th>
                    <th class="text-end">Size</th>
                    <th class="text-end pe-4">Modified</th>
                  </tr>
                </thead>
                <tbody>
                  <?php if (empty($storageSummary['largest_files'])): ?>
                    <tr><td colspan="4" class="text-center py-4 text-muted">No files detected.</td></tr>
                  <?php else: ?>
                    <?php foreach ($storageSummary['largest_files'] as $lf): ?>
                      <tr>
                        <td class="ps-4"><span class="badge bg-light text-dark border"><?= e($lf['category']) ?></span></td>
                        <td class="font-monospace text-truncate" style="max-width: 240px;" title="<?= e($lf['name']) ?>"><?= e($lf['name']) ?></td>
                        <td class="text-end font-monospace fw-bold text-dark"><?= e(MasterManager::formatBytes($lf['size'])) ?></td>
                        <td class="text-end pe-4 text-muted"><?= !empty($lf['modified']) ? date('Y-m-d', (int)$lf['modified']) : '-' ?></td>
                      </tr>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>

        <div class="col-12 col-lg-5">
          <div class="card border-0 shadow-sm rounded-4 bg-white h-100 overflow-hidden">
            <div class="card-header bg-white py-3 px-4 border-bottom d-flex justify-content-between align-items-center">
              <h6 class="fw-bold text-dark mb-0"><i class="bi bi-database-fill text-primary me-2"></i>MySQL Database Tables</h6>
              <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill font-monospace">
                <?= e(MasterManager::formatBytes($storageSummary['db_bytes'] ?? 0)) ?>
              </span>
            </div>
            <div class="table-responsive">
              <table class="table table-sm table-hover align-middle mb-0 small">
                <thead class="table-light">
                  <tr>
                    <th class="ps-4">Table</th>
                    <th class="text-end">Rows</th>
                    <th class="text-end pe-4">Size</th>
                  </tr>
                </thead>
                <tbody>
                  <?php if (empty($storageSummary['db_tables'])): ?>
                    <tr><td colspan="3" class="text-center py-4 text-muted">No table metrics available.</td></tr>
                  <?php else: ?>
                    <?php foreach ($storageSummary['db_tables'] as $tb): ?>
                      <tr>
                        <td class="ps-4 font-monospace fw-semibold text-dark"><?= e($tb['name']) ?></td>
                        <td class="text-end text-muted"><?= number_format((int)$tb['rows']) ?></td>
                        <td class="text-end pe-4 font-monospace fw-bold"><?= e(MasterManager::formatBytes($tb['bytes'])) ?></td>
                      </tr>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>

      <!-- Orphaned Files Scanner -->
      <div class="card border-0 shadow-sm rounded-4 bg-white mb-4 overflow-hidden">
        <div class="card-header bg-white py-3 px-4 border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2">
          <div>
            <h6 class="fw-bold text-dark mb-0"><i class="bi bi-broom text-warning me-2"></i>Orphaned Files &amp; Reclaimable Space</h6>
            <small class="text-muted">
              Files present in upload folders without a DB record &bull;
              Recycle Bin currently holds <strong><?= e(MasterManager::formatBytes($storageSummary['trash_bytes'] ?? 0)) ?></strong> (<?= (int)($storageSummary['trash_files'] ?? 0) ?> files)
              <a href="index.php?page=master_recycle_bin" class="ms-1 text-decoration-none fw-semibold">Open Recycle Bin</a>
            </small>
          </div>
          <?php if (!empty($orphans)): ?>
            <form action="index.php?page=master_clean_orphans" method="POST" onsubmit="return confirm('Permanently delete <?= count($orphans) ?> orphaned file(s) (<?= e(MasterManager::formatBytes($orphanBytes)) ?>)?');">
              <?= Csrf::field() ?>
              <button type="submit" class="btn btn-warning btn-sm rounded-pill px-3.5 fw-bold text-dark">
                <i class="bi bi-trash3 me-1"></i> Clean <?= count($orphans) ?> Orphan(s) (<?= e(MasterManager::formatBytes($orphanBytes)) ?>)
              </button>
            </form>
          <?php endif; ?>
        </div>
        <div class="card-body p-4">
          <?php if (empty($orphans)): ?>
            <div class="text-success small fw-semibold"><i class="bi bi-check-circle-fill me-1"></i> Storage is clean! Zero orphaned files detected.</div>
          <?php else: ?>
            <div class="table-responsive" style="max-height: 260px;">
              <table class="table table-sm table-hover mb-0 small">
                <thead class="table-light"><tr><th>Folder</th><th>Filename</th><th class="text-end">Size</th></tr></thead>
                <tbody>
                  <?php foreach ($orphans as $o): ?>
                    <tr>
                      <td><span class="badge bg-light text-dark border"><?= e($o['folder']) ?></span></td>
                      <td class="font-monospace"><?= e($o['name']) ?></td>
                      <td class="text-end font-monospace"><?= e(MasterManager::formatBytes((int)$o['size'])) ?></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </div>
      </div>

      <?php if (!empty($errorLogTail)): ?>
      <div class="card border-0 shadow-sm rounded-4 bg-white overflow-hidden">
        <div class="card-header bg-white py-3 px-4 border-bottom">
          <h6 class="fw-bold text-dark mb-0"><i class="bi bi-terminal text-danger me-2"></i>Recent Server Error Log (Last 30 lines)</h6>
        </div>
        <div class="card-body p-3 bg-dark text-light font-monospace small" style="max-height: 260px; overflow-y: auto;">
          <?php foreach ($errorLogTail as $line): ?>
            <div><?= e($line) ?></div>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endif; ?>

    </div>
  </main>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
