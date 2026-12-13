<?php
/**
 * Master Control Center — Admin & Staff Permission Matrix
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
          <h3 class="fw-bold text-dark mb-1"><i class="bi bi-sliders text-danger me-2"></i>Admin &amp; Lecturer Permission Matrix</h3>
          <p class="text-muted small mb-0">
            Control exactly what each <strong>Main Admin</strong>, <strong>Co-Admin</strong>, and <strong>Lecturer (Teacher)</strong> is permitted to access or modify. Master accounts automatically hold full authority.
          </p>
        </div>
      </div>

      <div class="row g-4">
        <?php foreach ($staff as $u): ?>
          <div class="col-12 col-xl-6">
            <div class="card border-0 shadow-sm rounded-4 bg-white h-100 overflow-hidden">
              <form action="index.php?page=master_save_permissions" method="POST">
                <?= Csrf::field() ?>
                <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">

                <div class="card-header bg-light py-3 px-4 border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2">
                  <div>
                    <div class="fw-bold text-dark"><?= e($u['name']) ?></div>
                    <div class="text-muted small font-monospace">
                      <?= e($u['email']) ?> &bull;
                      <span class="badge bg-white text-dark border text-uppercase"><?= e($u['role']) ?></span>
                      <?php if ($u['role'] === 'admin'): ?>
                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle">
                          <?= ($u['admin_level'] ?? 'co_admin') === 'main_admin' ? 'Main Admin' : 'Co-Admin' ?>
                        </span>
                      <?php endif; ?>
                    </div>
                  </div>
                  <button type="submit" class="btn btn-sm btn-danger rounded-pill px-3.5 fw-bold" style="background: #7A1418; border-color: #7A1418;">
                    <i class="bi bi-save-fill me-1"></i> Save Permissions
                  </button>
                </div>

                <div class="card-body p-3">
                  <div class="row g-2">
                    <?php foreach ($permDefs as $pkey => $pmeta):
                      $checked = !empty($u['permissions'][$pkey]);
                      $chkId = 'perm_' . (int)$u['id'] . '_' . $pkey;
                    ?>
                      <div class="col-12 col-md-6">
                        <label for="<?= $chkId ?>" class="d-flex align-items-start gap-2 p-2.5 rounded-3 border h-100 <?= $checked ? 'bg-light border-primary-subtle' : 'bg-white' ?>" style="cursor: pointer;">
                          <input class="form-check-input mt-1 flex-shrink-0" type="checkbox" name="perms[]" value="<?= e($pkey) ?>" id="<?= $chkId ?>" <?= $checked ? 'checked' : '' ?>>
                          <div>
                            <div class="fw-bold small text-dark"><?= e($pmeta['label']) ?></div>
                            <div class="text-muted" style="font-size: 0.72rem;"><?= e($pmeta['desc']) ?></div>
                          </div>
                        </label>
                      </div>
                    <?php endforeach; ?>
                  </div>
                </div>
              </form>
            </div>
          </div>
        <?php endforeach; ?>
      </div>

    </div>
  </main>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
