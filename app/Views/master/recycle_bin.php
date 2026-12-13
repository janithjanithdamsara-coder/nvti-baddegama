<?php
/**
 * Master Control Center — System Recycle Bin (Soft-Delete Recovery)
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
        <div class="card-body p-4 d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3">
          <div>
            <h3 class="fw-bold text-dark mb-1"><i class="bi bi-trash3-fill text-warning me-2"></i>Master Recycle Bin &amp; Recovery</h3>
            <p class="text-muted small mb-0">Restore accidentally deleted Students, Study Materials, Past Papers, or Assignments (with preserved files) — or purge permanently.</p>
          </div>
          <div class="d-flex gap-1.5 flex-wrap">
            <?php foreach (['all' => 'All', 'student' => 'Students', 'material' => 'Materials', 'paper' => 'Papers', 'assignment' => 'Assignments'] as $tk => $tl): ?>
              <a href="index.php?page=master_recycle_bin&type=<?= $tk ?>" class="btn btn-sm rounded-pill px-3 fw-bold <?= $typeFilter === $tk ? 'btn-dark' : 'btn-light text-secondary border' ?>">
                <?= $tl ?>
              </a>
            <?php endforeach; ?>
          </div>
        </div>
      </div>

      <div class="card border-0 shadow-sm rounded-4 bg-white overflow-hidden">
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light">
              <tr>
                <th class="ps-4">Type</th>
                <th>Item Title / Name</th>
                <th>Deleted By</th>
                <th>Deleted At</th>
                <th>File Backup</th>
                <th class="text-end pe-4">Recovery Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($items)): ?>
                <tr><td colspan="6" class="text-center py-5 text-muted">Recycle Bin is empty.</td></tr>
              <?php else: ?>
                <?php foreach ($items as $it): ?>
                  <tr>
                    <td class="ps-4">
                      <span class="badge bg-secondary-subtle text-dark border text-uppercase"><?= e($it['entity_type']) ?></span>
                    </td>
                    <td>
                      <div class="fw-bold text-dark"><?= e($it['title']) ?></div>
                      <small class="text-muted font-monospace">Original ID #<?= (int)$it['entity_id'] ?></small>
                    </td>
                    <td>
                      <div><?= e($it['deleted_by_name'] ?? 'System') ?></div>
                      <small class="text-muted text-uppercase"><?= e($it['deleted_by_role'] ?? '') ?></small>
                    </td>
                    <td class="font-monospace text-muted"><?= e($it['deleted_at']) ?></td>
                    <td>
                      <?php if (!empty($it['file_backup_path'])): ?>
                        <span class="badge bg-success-subtle text-success border border-success-subtle">File Preserved</span>
                      <?php else: ?>
                        <span class="text-muted">Metadata Only</span>
                      <?php endif; ?>
                    </td>
                    <td class="text-end pe-4">
                      <div class="d-inline-flex gap-2">
                        <form action="index.php?page=master_restore_trash" method="POST" class="d-inline m-0">
                          <?= Csrf::field() ?>
                          <input type="hidden" name="trash_id" value="<?= (int)$it['id'] ?>">
                          <button type="submit" class="btn btn-sm btn-success rounded-pill px-3 fw-bold">
                            <i class="bi bi-arrow-counterclockwise me-1"></i> Restore
                          </button>
                        </form>
                        <form action="index.php?page=master_purge_trash" method="POST" class="d-inline m-0" onsubmit="return confirm('Permanently delete this item and its backup file?');">
                          <?= Csrf::field() ?>
                          <input type="hidden" name="trash_id" value="<?= (int)$it['id'] ?>">
                          <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-3">
                            <i class="bi bi-x-lg"></i> Purge
                          </button>
                        </form>
                      </div>
                    </td>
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
