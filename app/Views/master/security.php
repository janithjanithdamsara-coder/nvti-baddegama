<?php
/**
 * Master Control Center — Immutable Audit Logs, Failed Logins & IP Firewall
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
          <h3 class="fw-bold text-dark mb-1"><i class="bi bi-shield-shaded text-danger me-2"></i>Master Security, Audit Logs &amp; IP Firewall</h3>
          <p class="text-muted small mb-0">Inspect tamper-proof activity across all roles, monitor brute-force login attempts, and block malicious IP addresses.</p>
        </div>
      </div>

      <div class="row g-4 mb-4">
        <!-- IP Blocklist Manager -->
        <div class="col-12 col-lg-5">
          <div class="card border-0 shadow-sm rounded-4 bg-white h-100">
            <div class="card-header bg-white py-3 px-4 border-bottom">
              <h6 class="fw-bold text-dark mb-0"><i class="bi bi-slash-circle-fill text-danger me-2"></i>IP Address Firewall (Blocklist)</h6>
            </div>
            <div class="card-body p-4">
              <form action="index.php?page=master_block_ip" method="POST" class="mb-3">
                <?= Csrf::field() ?>
                <div class="row g-2">
                  <div class="col-5">
                    <input type="text" class="form-control form-control-sm" name="ip_address" placeholder="IP e.g. 192.168.1.50" required>
                  </div>
                  <div class="col-5">
                    <input type="text" class="form-control form-control-sm" name="reason" placeholder="Reason">
                  </div>
                  <div class="col-2 d-grid">
                    <button type="submit" class="btn btn-danger btn-sm fw-bold">Block</button>
                  </div>
                </div>
              </form>

              <div class="table-responsive" style="max-height: 240px;">
                <table class="table table-sm mb-0 small">
                  <thead class="table-light"><tr><th>IP</th><th>Reason</th><th class="text-end">Action</th></tr></thead>
                  <tbody>
                    <?php if (empty($blockedIps)): ?>
                      <tr><td colspan="3" class="text-center text-muted py-3">No IPs currently blocked.</td></tr>
                    <?php else: ?>
                      <?php foreach ($blockedIps as $bi): ?>
                        <tr>
                          <td class="font-monospace fw-bold text-danger"><?= e($bi['ip_address']) ?></td>
                          <td class="text-muted"><?= e($bi['reason']) ?></td>
                          <td class="text-end">
                            <form action="index.php?page=master_unblock_ip" method="POST" class="m-0">
                              <?= Csrf::field() ?>
                              <input type="hidden" name="ip_id" value="<?= (int)$bi['id'] ?>">
                              <button type="submit" class="btn btn-sm btn-outline-success py-0 px-2">Unblock</button>
                            </form>
                          </td>
                        </tr>
                      <?php endforeach; ?>
                    <?php endif; ?>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>

        <!-- Recent Failed Login Attempts -->
        <div class="col-12 col-lg-7">
          <div class="card border-0 shadow-sm rounded-4 bg-white h-100">
            <div class="card-header bg-white py-3 px-4 border-bottom">
              <h6 class="fw-bold text-dark mb-0"><i class="bi bi-exclamation-triangle-fill text-warning me-2"></i>Recent Failed Login Attempts</h6>
            </div>
            <div class="table-responsive" style="max-height: 320px;">
              <table class="table table-sm table-hover mb-0 small">
                <thead class="table-light"><tr><th class="ps-3">Time</th><th>Identifier Entered</th><th>IP Address</th><th class="text-end pe-3">Quick Block</th></tr></thead>
                <tbody>
                  <?php if (empty($failedLogins)): ?>
                    <tr><td colspan="4" class="text-center text-muted py-4">No failed login attempts recorded.</td></tr>
                  <?php else: ?>
                    <?php foreach ($failedLogins as $fl): ?>
                      <tr>
                        <td class="ps-3 font-monospace text-muted"><?= e($fl['created_at']) ?></td>
                        <td class="fw-semibold"><?= e($fl['email']) ?></td>
                        <td class="font-monospace"><?= e($fl['ip_address']) ?></td>
                        <td class="text-end pe-3">
                          <form action="index.php?page=master_block_ip" method="POST" class="m-0">
                            <?= Csrf::field() ?>
                            <input type="hidden" name="ip_address" value="<?= e($fl['ip_address']) ?>">
                            <input type="hidden" name="reason" value="Failed login attempts">
                            <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2">Block IP</button>
                          </form>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>

      <!-- Full Immutable Audit Logs -->
      <div class="card border-0 shadow-sm rounded-4 bg-white overflow-hidden">
        <div class="card-header bg-white py-3 px-4 border-bottom d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
          <h6 class="fw-bold text-dark mb-0"><i class="bi bi-journal-text text-primary me-2"></i>System Audit Trail (Last 120 Events)</h6>
          <form action="index.php" method="GET" class="d-flex gap-2">
            <input type="hidden" name="page" value="master_security">
            <select name="role" class="form-select form-select-sm" style="width: 140px;">
              <option value="all">All Roles</option>
              <?php foreach (['master', 'admin', 'teacher', 'student'] as $r): ?>
                <option value="<?= $r ?>" <?= $roleFilter === $r ? 'selected' : '' ?>><?= ucfirst($r) ?></option>
              <?php endforeach; ?>
            </select>
            <input type="text" class="form-control form-control-sm" name="search" value="<?= e($search) ?>" placeholder="Search action, user, IP...">
            <button type="submit" class="btn btn-sm btn-dark px-3">Filter</button>
          </form>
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
                <th class="pe-4">IP</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($auditLogs as $al): ?>
                <tr>
                  <td class="ps-4 font-monospace text-muted"><?= e($al['created_at']) ?></td>
                  <td class="fw-semibold text-dark"><?= e($al['user_name'] ?? 'System') ?></td>
                  <td><span class="badge bg-light text-dark border text-uppercase"><?= e($al['user_role'] ?? 'system') ?></span></td>
                  <td><span class="badge bg-primary-subtle text-primary border border-primary-subtle font-monospace"><?= e($al['action']) ?></span></td>
                  <td class="text-secondary"><?= e($al['details']) ?></td>
                  <td class="pe-4 font-monospace text-muted"><?= e($al['ip_address'] ?? '-') ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

    </div>
  </main>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
