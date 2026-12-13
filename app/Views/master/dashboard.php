<?php
/**
 * Master Control Center — Executive Dashboard
 * NVTI Baddegama National Diploma Portal
 */

require_once __DIR__ . '/../layouts/header.php';
require_once __DIR__ . '/../layouts/navbar.php';

$isMaint = ($settings['maintenance_mode'] ?? '0') === '1';
?>

<div class="app-wrapper">
  <?php require_once __DIR__ . '/../layouts/sidebar.php'; ?>

  <main class="main-content">
    <div class="container-fluid">
      <?= Flash::render() ?>

      <!-- Master Hero Banner -->
      <div class="card border-0 shadow-sm rounded-4 mb-4 overflow-hidden text-white" style="background: linear-gradient(135deg, #1e1b4b 0%, #7A1418 100%);">
        <div class="card-body p-4 p-lg-4">
          <div class="d-flex flex-column flex-lg-row justify-content-between align-items-start align-items-lg-center gap-3">
            <div>
              <div class="d-flex align-items-center gap-2 mb-2 flex-wrap">
                <span class="badge bg-warning text-dark fw-bold rounded-pill px-3 py-1">
                  <i class="bi bi-crown-fill me-1"></i> MASTER CONTROL CENTER
                </span>
                <?php if ($isMaint): ?>
                  <span class="badge bg-danger text-white fw-bold rounded-pill px-3 py-1">
                    <i class="bi bi-cone-striped me-1"></i> MAINTENANCE MODE ACTIVE
                  </span>
                <?php else: ?>
                  <span class="badge bg-success text-white fw-bold rounded-pill px-3 py-1">
                    <i class="bi bi-broadcast me-1"></i> SYSTEM LIVE
                  </span>
                <?php endif; ?>
              </div>
              <h3 class="fw-bold mb-1">Full System Authority &amp; Control</h3>
              <p class="mb-0 text-white-50 small">
                Manage Admins, Lecturers &amp; Students, Permission Matrix, Feature Switches, Impersonation, Storage Backups, Recycle Bin &amp; IP Firewall.
              </p>
            </div>

            <div class="d-flex flex-wrap gap-2">
              <a href="index.php?page=master_users" class="btn btn-light btn-sm rounded-pill px-3 fw-bold">
                <i class="bi bi-people-fill me-1 text-primary"></i> Users &amp; Impersonate
              </a>
              <a href="index.php?page=master_permissions" class="btn btn-outline-light btn-sm rounded-pill px-3 fw-semibold">
                <i class="bi bi-sliders me-1"></i> Permissions
              </a>
              <a href="index.php?page=master_backup_db" class="btn btn-warning btn-sm rounded-pill px-3 fw-bold text-dark">
                <i class="bi bi-download me-1"></i> 1-Click SQL Backup
              </a>
            </div>
          </div>
        </div>
      </div>

      <!-- KPI Grid -->
      <div class="row g-3 mb-4">
        <div class="col-6 col-md-4 col-xl-2">
          <div class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100">
            <div class="text-muted small fw-semibold mb-1">Admins / Masters</div>
            <div class="h3 fw-bold text-dark mb-0"><?= $counts['admin'] + $counts['master'] ?></div>
            <small class="text-muted"><?= $counts['master'] ?> Master &bull; <?= $counts['admin'] ?> Admin</small>
          </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
          <div class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100">
            <div class="text-muted small fw-semibold mb-1">Lecturers &amp; Students</div>
            <div class="h3 fw-bold text-primary mb-0"><?= $counts['student'] ?></div>
            <small class="text-muted"><?= $counts['teacher'] ?> Teachers &bull; <?= $counts['pending'] ?> Pending</small>
          </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
          <div class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100">
            <div class="text-muted small fw-semibold mb-1">VPS Free Space</div>
            <div class="h3 fw-bold <?= $storageSummary['health_status'] === 'critical' ? 'text-danger' : ($storageSummary['health_status'] === 'warning' ? 'text-warning' : 'text-success') ?> mb-0">
              <?= e(MasterManager::formatBytes($storageSummary['disk_free'])) ?>
            </div>
            <small class="text-muted">Web: <?= e(MasterManager::formatBytes($storageSummary['portal_combined_bytes'])) ?></small>
          </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
          <div class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100">
            <div class="text-muted small fw-semibold mb-1">Recycle Bin</div>
            <div class="h3 fw-bold text-warning mb-0"><?= $counts['trash'] ?></div>
            <small class="text-muted"><a href="index.php?page=master_recycle_bin" class="text-decoration-none">Recoverable items</a></small>
          </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
          <div class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100">
            <div class="text-muted small fw-semibold mb-1">Failed Logins (24h)</div>
            <div class="h3 fw-bold <?= $counts['failed_24h'] > 10 ? 'text-danger' : 'text-dark' ?> mb-0"><?= $counts['failed_24h'] ?></div>
            <small class="text-muted"><?= $counts['blocked_ips'] ?> Blocked IPs</small>
          </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
          <div class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100">
            <div class="text-muted small fw-semibold mb-1">Active Cohorts</div>
            <div class="h3 fw-bold text-success mb-0"><?= $counts['batches'] ?></div>
            <small class="text-muted"><?= $counts['materials'] ?> Study Materials</small>
          </div>
        </div>
      </div>

      <!-- Live VPS & Website Storage Monitor -->
      <?php
        $showMasterLinks = true;
        $showFolderBars = true;
        require __DIR__ . '/../layouts/storage_monitor_card.php';
      ?>

      <div class="row g-4 mb-4">
        <!-- Quick Feature Switches -->
        <div class="col-12 col-lg-6">
          <div class="card border-0 shadow-sm rounded-4 bg-white h-100">
            <div class="card-header bg-white border-bottom py-3 px-4 d-flex justify-content-between align-items-center">
              <h6 class="fw-bold text-dark mb-0"><i class="bi bi-toggles text-primary me-2"></i>Live System Feature Switches</h6>
              <a href="index.php?page=master_settings" class="btn btn-sm btn-outline-secondary rounded-pill px-3">All Settings</a>
            </div>
            <div class="card-body p-3">
              <?php
                $switches = [
                  'maintenance_mode'         => ['label' => 'Maintenance Mode (Block Non-Masters)', 'icon' => 'bi-cone-striped', 'dangerOn' => true],
                  'allow_registration'       => ['label' => 'Student Self-Registration', 'icon' => 'bi-person-plus-fill', 'dangerOn' => false],
                  'allow_monitor_attendance' => ['label' => 'Monitor Batch Attendance Marking', 'icon' => 'bi-calendar2-check-fill', 'dangerOn' => false],
                  'allow_student_docs'       => ['label' => 'Student Document Uploads', 'icon' => 'bi-file-earmark-check-fill', 'dangerOn' => false],
                  'allow_project_edits'      => ['label' => 'Final Project Uploads & Edits', 'icon' => 'bi-layers-fill', 'dangerOn' => false],
                  'global_banner_enabled'    => ['label' => 'Global Portal Broadcast Banner', 'icon' => 'bi-megaphone-fill', 'dangerOn' => false],
                ];
              ?>
              <div class="list-group list-group-flush">
                <?php foreach ($switches as $key => $sw):
                  $on = ($settings[$key] ?? '0') === '1';
                ?>
                  <div class="list-group-item px-2 py-2.5 d-flex justify-content-between align-items-center gap-2">
                    <div class="d-flex align-items-center gap-2.5">
                      <i class="bi <?= $sw['icon'] ?> fs-5 <?= $on ? ($sw['dangerOn'] ? 'text-danger' : 'text-success') : 'text-muted' ?>"></i>
                      <span class="fw-semibold small text-dark"><?= e($sw['label']) ?></span>
                    </div>
                    <form action="index.php?page=master_quick_toggle" method="POST" class="m-0">
                      <?= Csrf::field() ?>
                      <input type="hidden" name="setting_key" value="<?= e($key) ?>">
                      <button type="submit" class="btn btn-sm rounded-pill px-3 fw-bold <?= $on ? ($sw['dangerOn'] ? 'btn-danger' : 'btn-success') : 'btn-outline-secondary' ?>">
                        <?= $on ? 'ON' : 'OFF' ?>
                      </button>
                    </form>
                  </div>
                <?php endforeach; ?>
              </div>

              <!-- 1-Click Seasonal Theme Quick Selector -->
              <div class="border-top mt-2 pt-3 px-2">
                <div class="d-flex justify-content-between align-items-center mb-2">
                  <span class="small fw-bold text-dark"><i class="bi bi-snow text-info me-1"></i>Seasonal Theme &amp; Navbar Decoration</span>
                  <small class="text-muted">1-Click Switch</small>
                </div>
                <div class="d-flex flex-wrap gap-1.5">
                  <?php
                    $curSeason = $settings['seasonal_theme'] ?? 'none';
                    foreach (MasterManager::getAvailableSeasons() as $sKey => $sMeta):
                      $isAct = ($curSeason === $sKey);
                  ?>
                    <form action="index.php?page=master_set_season" method="POST" class="m-0">
                      <?= Csrf::field() ?>
                      <input type="hidden" name="seasonal_theme" value="<?= e($sKey) ?>">
                      <button type="submit" class="btn btn-sm rounded-pill px-2.5 py-1 fw-semibold <?= $isAct ? 'btn-danger' : 'btn-outline-secondary' ?>" style="<?= $isAct ? 'background:#7A1418;border-color:#7A1418;' : '' ?>">
                        <i class="bi <?= e($sMeta['icon']) ?> me-1"></i><?= e($sMeta['short']) ?>
                      </button>
                    </form>
                  <?php endforeach; ?>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Quick Impersonate & Portal Jump -->
        <div class="col-12 col-lg-6">
          <div class="card border-0 shadow-sm rounded-4 bg-white h-100">
            <div class="card-header bg-white border-bottom py-3 px-4">
              <h6 class="fw-bold text-dark mb-0"><i class="bi bi-incognito text-danger me-2"></i>Quick Impersonate ("View As User") &amp; Portals</h6>
            </div>
            <div class="card-body p-4">
              <form action="index.php?page=master_impersonate" method="POST" class="mb-4">
                <?= Csrf::field() ?>
                <label class="form-label small fw-semibold text-muted">Select an active Admin, Lecturer, or Student to view their exact portal:</label>
                <div class="input-group">
                  <select name="user_id" class="form-select" required>
                    <option value="">-- Choose User Account --</option>
                    <?php foreach ($quickUsers as $qu): ?>
                      <option value="<?= (int)$qu['id'] ?>">
                        [<?= strtoupper(e($qu['role'])) ?>] <?= e($qu['name']) ?> (<?= e($qu['email']) ?>)
                      </option>
                    <?php endforeach; ?>
                  </select>
                  <button type="submit" class="btn btn-dark fw-bold px-3">
                    <i class="bi bi-box-arrow-in-right me-1"></i> View As
                  </button>
                </div>
              </form>

              <div class="border-top pt-3">
                <div class="small fw-bold text-muted text-uppercase mb-2">Direct Portal Access (As Master)</div>
                <div class="d-flex flex-wrap gap-2">
                  <a href="index.php?page=admin_dashboard" class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-semibold">
                    <i class="bi bi-speedometer2 me-1"></i> Admin Panel
                  </a>
                  <a href="index.php?page=teacher_attendance" class="btn btn-sm btn-outline-success rounded-pill px-3 fw-semibold">
                    <i class="bi bi-calendar-check me-1"></i> Attendance Sheet
                  </a>
                  <a href="index.php?page=admin_projects" class="btn btn-sm btn-outline-danger rounded-pill px-3 fw-semibold">
                    <i class="bi bi-layers me-1"></i> Final Projects Tracker
                  </a>
                  <a href="index.php?page=admin_materials" class="btn btn-sm btn-outline-dark rounded-pill px-3 fw-semibold">
                    <i class="bi bi-folder2-open me-1"></i> Classroom Hub
                  </a>
                  <a href="index.php?page=master_storage" class="btn btn-sm btn-outline-secondary rounded-pill px-3 fw-semibold">
                    <i class="bi bi-hdd-stack me-1"></i> Storage &amp; Backups
                  </a>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Recent System Audit Feed -->
      <div class="card border-0 shadow-sm rounded-4 bg-white overflow-hidden">
        <div class="card-header bg-white border-bottom py-3 px-4 d-flex justify-content-between align-items-center">
          <h6 class="fw-bold text-dark mb-0"><i class="bi bi-activity text-danger me-2"></i>Live System Activity Stream</h6>
          <a href="index.php?page=master_security" class="btn btn-sm btn-outline-dark rounded-pill px-3">Full Security &amp; Firewall</a>
        </div>
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light">
              <tr>
                <th class="ps-4">Time</th>
                <th>User</th>
                <th>Role</th>
                <th>Action</th>
                <th>Details</th>
                <th class="pe-4">IP Address</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($recentLogs)): ?>
                <tr><td colspan="6" class="text-center py-4 text-muted">No activity logs recorded yet.</td></tr>
              <?php else: ?>
                <?php foreach ($recentLogs as $lg): ?>
                  <tr>
                    <td class="ps-4 text-muted font-monospace"><?= e($lg['created_at']) ?></td>
                    <td class="fw-semibold text-dark"><?= e($lg['user_name'] ?? 'System') ?></td>
                    <td><span class="badge bg-light text-dark border text-uppercase"><?= e($lg['user_role'] ?? 'system') ?></span></td>
                    <td><span class="badge bg-primary-subtle text-primary border border-primary-subtle font-monospace"><?= e($lg['action']) ?></span></td>
                    <td class="text-secondary"><?= e($lg['details']) ?></td>
                    <td class="pe-4 font-monospace text-muted"><?= e($lg['ip_address'] ?? '-') ?></td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

    </div>
  </main>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
