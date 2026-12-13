<?php
/**
 * Master Control Center — All Users, Roles & Impersonation Manager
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
            <h3 class="fw-bold text-dark mb-1"><i class="bi bi-people-fill text-danger me-2"></i>Master User &amp; Role Control</h3>
            <p class="text-muted small mb-0">Create, edit, suspend, reset passwords, delete, or impersonate any Master, Admin, Lecturer, or Student.</p>
          </div>
          <button type="button" class="btn btn-danger rounded-pill px-4 fw-bold" id="openNewUserModalBtn" style="background: #7A1418; border-color: #7A1418;">
            <i class="bi bi-person-plus-fill me-1"></i> Create New Account
          </button>
        </div>
      </div>

      <!-- Role Filter Tabs + Search -->
      <div class="card border-0 shadow-sm rounded-4 mb-4 bg-white">
        <div class="card-body p-3 d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3">
          <div class="d-flex flex-wrap gap-1.5">
            <?php foreach (['all' => 'All', 'master' => 'Masters', 'admin' => 'Admins', 'teacher' => 'Teachers', 'student' => 'Students'] as $rk => $rl): ?>
              <a href="index.php?page=master_users&role=<?= $rk ?>&search=<?= urlencode($search) ?>"
                 class="btn btn-sm rounded-pill px-3 fw-bold <?= $roleFilter === $rk ? 'btn-dark' : 'btn-light text-secondary border' ?>">
                <?= $rl ?> <span class="badge bg-white text-dark ms-1"><?= (int)$roleStats[$rk] ?></span>
              </a>
            <?php endforeach; ?>
          </div>

          <form action="index.php" method="GET" class="d-flex gap-2">
            <input type="hidden" name="page" value="master_users">
            <input type="hidden" name="role" value="<?= e($roleFilter) ?>">
            <input type="text" class="form-control form-control-sm" name="search" value="<?= e($search) ?>" placeholder="Search name, email, MIS...">
            <button type="submit" class="btn btn-sm btn-primary px-3 fw-semibold">Search</button>
          </form>
        </div>
      </div>

      <!-- Users Table -->
      <div class="card border-0 shadow-sm rounded-4 bg-white overflow-hidden">
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light">
              <tr>
                <th class="ps-4">ID</th>
                <th>User</th>
                <th>Role / Access Level</th>
                <th>Status</th>
                <th>Batch / Code</th>
                <th class="text-end pe-4">Master Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($users)): ?>
                <tr><td colspan="6" class="text-center py-5 text-muted">No users found.</td></tr>
              <?php else: ?>
                <?php foreach ($users as $u):
                  $isSelf = ((int)$u['id'] === (int)Auth::id());
                  $roleBadge = match ($u['role']) {
                    'master'  => 'bg-dark text-warning',
                    'admin'   => 'bg-danger-subtle text-danger border border-danger-subtle',
                    'teacher' => 'bg-primary-subtle text-primary border border-primary-subtle',
                    default   => 'bg-info-subtle text-info border border-info-subtle',
                  };
                ?>
                  <tr>
                    <td class="ps-4 font-monospace text-muted">#<?= (int)$u['id'] ?></td>
                    <td>
                      <div class="fw-bold text-dark">
                        <?= e($u['name']) ?>
                        <?php if ($isSelf): ?><span class="badge bg-warning text-dark ms-1">You</span><?php endif; ?>
                      </div>
                      <div class="text-muted font-monospace" style="font-size: 0.76rem;"><?= e($u['email']) ?></div>
                    </td>
                    <td>
                      <span class="badge rounded-pill px-2.5 py-1 text-uppercase <?= $roleBadge ?>">
                        <?= e($u['role']) ?>
                      </span>
                      <?php if ($u['role'] === 'admin'): ?>
                        <span class="badge bg-light text-dark border ms-1"><?= ($u['admin_level'] ?? 'co_admin') === 'main_admin' ? 'Main Admin' : 'Co-Admin' ?></span>
                      <?php endif; ?>
                    </td>
                    <td>
                      <?php if ($u['status'] === 'active'): ?>
                        <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2.5">Active</span>
                      <?php elseif ($u['status'] === 'pending'): ?>
                        <span class="badge bg-warning-subtle text-warning border border-warning-subtle rounded-pill px-2.5">Pending</span>
                      <?php else: ?>
                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-2.5">Suspended</span>
                      <?php endif; ?>
                    </td>
                    <td>
                      <?php if ($u['role'] === 'student'): ?>
                        <div class="font-monospace"><?= e($u['mis_number'] ?: ($u['student_code'] ?: '-')) ?></div>
                        <small class="text-muted"><?= e($u['class_name'] ?? '') ?></small>
                      <?php else: ?>
                        <span class="text-muted">-</span>
                      <?php endif; ?>
                    </td>
                    <td class="text-end pe-4">
                      <div class="d-inline-flex gap-1.5 flex-wrap justify-content-end">
                        <?php if (!$isSelf && $u['status'] === 'active'): ?>
                          <form action="index.php?page=master_impersonate" method="POST" class="d-inline m-0">
                            <?= Csrf::field() ?>
                            <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                            <button type="submit" class="btn btn-sm btn-outline-dark rounded-pill px-2.5" title="View portal as this user">
                              <i class="bi bi-incognito me-1"></i> View As
                            </button>
                          </form>
                        <?php endif; ?>

                        <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-2.5 edit-user-btn"
                                data-user="<?= e(json_encode([
                                  'id' => (int)$u['id'],
                                  'name' => $u['name'],
                                  'email' => $u['email'],
                                  'role' => $u['role'],
                                  'admin_level' => $u['admin_level'] ?? 'co_admin',
                                  'status' => $u['status'],
                                ])) ?>">
                          <i class="bi bi-pencil-fill"></i> Edit
                        </button>

                        <?php if (!$isSelf): ?>
                          <form action="index.php?page=master_toggle_user" method="POST" class="d-inline m-0">
                            <?= Csrf::field() ?>
                            <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                            <button type="submit" class="btn btn-sm <?= $u['status'] === 'active' ? 'btn-outline-warning text-dark' : 'btn-outline-success' ?> rounded-pill px-2.5">
                              <?= $u['status'] === 'active' ? 'Suspend' : 'Activate' ?>
                            </button>
                          </form>

                          <form action="index.php?page=master_delete_user" method="POST" class="d-inline m-0" onsubmit="return confirm('Delete account for <?= e(addslashes($u['name'])) ?>?');">
                            <?= Csrf::field() ?>
                            <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                            <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-2.5" title="Delete User">
                              <i class="bi bi-trash3"></i>
                            </button>
                          </form>
                        <?php endif; ?>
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

<!-- Create / Edit User Modal -->
<div class="modal fade" id="masterUserModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 rounded-4 shadow">
      <div class="modal-header border-bottom py-3 px-4 bg-light">
        <h6 class="modal-title fw-bold mb-0" id="userModalTitle">Create User Account</h6>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form action="index.php?page=master_save_user" method="POST">
        <?= Csrf::field() ?>
        <input type="hidden" name="user_id" id="mUserId" value="">
        <div class="modal-body p-4">
          <div class="mb-3">
            <label class="form-label small fw-bold">Full Name *</label>
            <input type="text" class="form-control" name="name" id="mUserName" required>
          </div>
          <div class="mb-3">
            <label class="form-label small fw-bold">Email Address *</label>
            <input type="email" class="form-control" name="email" id="mUserEmail" required>
          </div>
          <div class="row g-2 mb-3">
            <div class="col-6">
              <label class="form-label small fw-bold">System Role *</label>
              <select class="form-select" name="role" id="mUserRole">
                <option value="master">Master Controller</option>
                <option value="admin">Administrator</option>
                <option value="teacher">Lecturer (Teacher)</option>
                <option value="student">Student</option>
              </select>
            </div>
            <div class="col-6" id="adminLevelWrap">
              <label class="form-label small fw-bold">Admin Level</label>
              <select class="form-select" name="admin_level" id="mUserAdminLevel">
                <option value="main_admin">Main Admin</option>
                <option value="co_admin">Co-Admin</option>
              </select>
            </div>
          </div>
          <div class="row g-2 mb-3">
            <div class="col-6">
              <label class="form-label small fw-bold">Account Status</label>
              <select class="form-select" name="status" id="mUserStatus">
                <option value="active">Active</option>
                <option value="pending">Pending</option>
                <option value="suspended">Suspended</option>
              </select>
            </div>
            <div class="col-6" id="batchSelectWrap">
              <label class="form-label small fw-bold">Batch (New Student)</label>
              <select class="form-select" name="class_id">
                <?php foreach ($classes as $cls): ?>
                  <option value="<?= (int)$cls['id'] ?>"><?= e($cls['class_name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="mb-1">
            <label class="form-label small fw-bold" id="mPassLabel">Password *</label>
            <input type="password" class="form-control" name="password" id="mUserPass" placeholder="Min 6 characters (leave blank on edit to keep current)">
          </div>
        </div>
        <div class="modal-footer bg-light border-top px-4 py-2.5">
          <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-danger btn-sm rounded-pill px-4 fw-bold" style="background: #7A1418; border-color: #7A1418;">Save Account</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
  const modalEl = document.getElementById('masterUserModal');
  const modal = new bootstrap.Modal(modalEl);
  const roleSel = document.getElementById('mUserRole');
  const adminWrap = document.getElementById('adminLevelWrap');
  const batchWrap = document.getElementById('batchSelectWrap');

  function syncFields() {
    adminWrap.style.display = (roleSel.value === 'admin') ? '' : 'none';
    batchWrap.style.display = (roleSel.value === 'student' && !document.getElementById('mUserId').value) ? '' : 'none';
  }
  roleSel.addEventListener('change', syncFields);

  document.getElementById('openNewUserModalBtn').addEventListener('click', function () {
    document.getElementById('userModalTitle').textContent = 'Create New User Account';
    document.getElementById('mUserId').value = '';
    document.getElementById('mUserName').value = '';
    document.getElementById('mUserEmail').value = '';
    document.getElementById('mUserRole').value = 'admin';
    document.getElementById('mUserAdminLevel').value = 'co_admin';
    document.getElementById('mUserStatus').value = 'active';
    document.getElementById('mUserPass').value = '';
    document.getElementById('mUserPass').required = true;
    document.getElementById('mPassLabel').textContent = 'Password *';
    syncFields();
    modal.show();
  });

  document.querySelectorAll('.edit-user-btn').forEach(function (btn) {
    btn.addEventListener('click', function () {
      const u = JSON.parse(this.getAttribute('data-user'));
      document.getElementById('userModalTitle').textContent = 'Edit User #' + u.id + ' (' + u.name + ')';
      document.getElementById('mUserId').value = u.id;
      document.getElementById('mUserName').value = u.name;
      document.getElementById('mUserEmail').value = u.email;
      document.getElementById('mUserRole').value = u.role;
      document.getElementById('mUserAdminLevel').value = u.admin_level || 'co_admin';
      document.getElementById('mUserStatus').value = u.status;
      document.getElementById('mUserPass').value = '';
      document.getElementById('mUserPass').required = false;
      document.getElementById('mPassLabel').textContent = 'New Password (Optional)';
      syncFields();
      modal.show();
    });
  });
});
</script>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
