<?php
require_once __DIR__ . '/../layouts/header.php';
require_once __DIR__ . '/../layouts/navbar.php';

$currentFilterVal = !empty($showAllBatches) ? 'all' : (string)($selectedClassId ?? $activeClassId ?? 1);
$defaultDeadline = date('Y-m-d\T23:59', strtotime('+7 days'));

$assignmentList = $assignments ?? [];
$totalAssignments = count($assignmentList);
$activeCount = 0;
$closedCount = 0;
$totalSubmissions = 0;
$totalApproved = 0;
$nowTs = time();

foreach ($assignmentList as $row) {
    if (strtotime((string)$row['deadline']) >= $nowTs) {
        $activeCount++;
    } else {
        $closedCount++;
    }
    $totalSubmissions += (int)($row['submission_count'] ?? 0);
    $totalApproved += (int)($row['approved_count'] ?? 0);
}
$totalPending = max(0, $totalSubmissions - $totalApproved);
?>

<style>
  .asg-kpi-card {
    background: #fff;
    border: 1px solid #eef0f3;
    border-radius: 1rem;
    box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
    transition: transform 0.15s ease, box-shadow 0.15s ease;
    min-width: 0;
  }
  .asg-kpi-card:hover {
    transform: translateY(-1px);
    box-shadow: 0 6px 18px rgba(15, 23, 42, 0.07);
  }
  .asg-kpi-icon {
    width: 42px;
    height: 42px;
    border-radius: 0.75rem;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 1.15rem;
    flex-shrink: 0;
  }
  .asg-filter-pill {
    border: 1px solid #dee2e6;
    background: #fff;
    color: #495057;
    border-radius: 999px;
    padding: 0.3rem 0.85rem;
    font-size: 0.8rem;
    font-weight: 600;
    transition: all 0.15s ease;
    white-space: nowrap;
  }
  .asg-filter-pill:hover {
    border-color: #7A1418;
    color: #7A1418;
    background: #fdf2f2;
  }
  .asg-filter-pill.active {
    background: #7A1418;
    border-color: #7A1418;
    color: #fff;
    box-shadow: 0 2px 6px rgba(122, 20, 24, 0.25);
  }
  .asg-item-card {
    background: #fff;
    border: 1px solid #e9ecef;
    border-left: 4px solid #198754;
    border-radius: 1rem;
    box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
    overflow: hidden;
    min-width: 0;
    overflow-wrap: anywhere;
    transition: box-shadow 0.18s ease, transform 0.18s ease;
  }
  .asg-item-card.is-closed {
    border-left-color: #dc3545;
  }
  .asg-item-card:hover {
    box-shadow: 0 8px 24px rgba(15, 23, 42, 0.08);
    transform: translateY(-1px);
  }
  .asg-meta-item {
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    min-width: 0;
    color: #495057;
  }
  .asg-search-wrap {
    position: relative;
    flex: 1 1 240px;
    max-width: 340px;
  }
  .asg-search-wrap .bi-search {
    position: absolute;
    left: 0.85rem;
    top: 50%;
    transform: translateY(-50%);
    color: #6c757d;
    pointer-events: none;
    font-size: 0.85rem;
  }
  .asg-search-wrap input {
    padding-left: 2.25rem;
  }
  .asg-btn-maroon {
    background: #7A1418;
    border-color: #7A1418;
    color: #fff;
  }
  .asg-btn-maroon:hover,
  .asg-btn-maroon:focus {
    background: #5f0f12;
    border-color: #5f0f12;
    color: #fff;
  }
</style>

<div class="app-wrapper">
  <?php require_once __DIR__ . '/../layouts/sidebar.php'; ?>

  <main class="main-content">
    <div class="container-fluid">
      <?= Flash::render() ?>

      <!-- ================= HEADER & FILTER TOOLBAR ================= -->
      <div class="card border-0 shadow-sm rounded-4 mb-4 bg-white">
        <div class="card-body p-3 p-md-4">
          <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3">
            <div style="min-width: 0;">
              <h4 class="fw-bold mb-1 text-dark">
                <i class="bi bi-clipboard-check-fill me-2" style="color: #7A1418;"></i>Assignments &amp; Deadlines Hub
              </h4>
              <p class="text-muted small mb-0">Create coursework assignments, assign lecturers, review submissions, and manage deadlines without clutter.</p>
            </div>

            <button type="button"
                    class="btn asg-btn-maroon btn-sm rounded-pill px-4 py-2 fw-bold shadow-sm d-inline-flex align-items-center gap-2 flex-shrink-0"
                    data-bs-toggle="modal"
                    data-bs-target="#adminCreateAssignmentModal">
              <i class="bi bi-plus-circle-fill"></i> Create New Assignment
            </button>
          </div>

          <div class="mt-3 pt-3 border-top d-flex flex-column flex-lg-row justify-content-between align-items-stretch align-items-lg-center gap-2">
            <div class="d-flex flex-wrap align-items-center gap-2 flex-grow-1" style="min-width: 0;">
              <div class="asg-search-wrap">
                <i class="bi bi-search"></i>
                <input type="search"
                       id="adminAsgSearch"
                       class="form-control form-control-sm rounded-pill border-secondary-subtle"
                       placeholder="Search title, subject, or lecturer..."
                       aria-label="Search assignments">
              </div>

              <div class="d-flex flex-wrap align-items-center gap-1" role="group" aria-label="Filter assignments by status">
                <button type="button" class="asg-filter-pill active" data-status-filter="all">
                  All (<?= $totalAssignments ?>)
                </button>
                <button type="button" class="asg-filter-pill" data-status-filter="active">
                  Active (<?= $activeCount ?>)
                </button>
                <button type="button" class="asg-filter-pill" data-status-filter="closed">
                  Closed (<?= $closedCount ?>)
                </button>
              </div>
            </div>

            <div class="d-flex align-items-center gap-2 flex-shrink-0">
              <label for="adminAsgBatchFilter" class="small fw-bold text-secondary mb-0 text-nowrap">Batch:</label>
              <select id="adminAsgBatchFilter"
                      class="form-select form-select-sm rounded-pill fw-semibold border-secondary-subtle"
                      style="max-width: 100%; min-width: 210px;"
                      onchange="window.location.href='index.php?page=admin_assignments&class_id=' + this.value">
                <option value="all" <?= !empty($showAllBatches) ? 'selected' : '' ?>>All Batches (සියලුම Batches)</option>
                <?php foreach (($classes ?? []) as $cl): ?>
                  <option value="<?= (int)$cl['id'] ?>" <?= (empty($showAllBatches) && (int)$cl['id'] === (int)($selectedClassId ?? 0)) ? 'selected' : '' ?>>
                    <?= e($cl['class_name']) ?> (<?= ($cl['status'] ?? '') === 'active' ? 'Active' : 'Archived' ?>)
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
        </div>
      </div>

      <!-- ================= KPI SUMMARY STRIP ================= -->
      <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3">
          <div class="asg-kpi-card p-3 h-100 d-flex align-items-center gap-3">
            <span class="asg-kpi-icon bg-primary-subtle text-primary">
              <i class="bi bi-journal-text"></i>
            </span>
            <div style="min-width: 0;">
              <div class="text-muted small fw-semibold text-truncate">Total Assignments</div>
              <div class="fs-4 fw-bold text-dark lh-1 mt-1"><?= $totalAssignments ?></div>
            </div>
          </div>
        </div>

        <div class="col-6 col-xl-3">
          <div class="asg-kpi-card p-3 h-100 d-flex align-items-center gap-3">
            <span class="asg-kpi-icon bg-success-subtle text-success">
              <i class="bi bi-check-circle-fill"></i>
            </span>
            <div style="min-width: 0;">
              <div class="text-muted small fw-semibold text-truncate">Active / Open</div>
              <div class="fs-4 fw-bold text-success lh-1 mt-1"><?= $activeCount ?></div>
            </div>
          </div>
        </div>

        <div class="col-6 col-xl-3">
          <div class="asg-kpi-card p-3 h-100 d-flex align-items-center gap-3">
            <span class="asg-kpi-icon bg-danger-subtle text-danger">
              <i class="bi bi-lock-fill"></i>
            </span>
            <div style="min-width: 0;">
              <div class="text-muted small fw-semibold text-truncate">Closed</div>
              <div class="fs-4 fw-bold text-danger lh-1 mt-1"><?= $closedCount ?></div>
            </div>
          </div>
        </div>

        <div class="col-6 col-xl-3">
          <div class="asg-kpi-card p-3 h-100 d-flex align-items-center gap-3">
            <span class="asg-kpi-icon" style="background: #fdf2f2; color: #7A1418;">
              <i class="bi bi-inbox-fill"></i>
            </span>
            <div style="min-width: 0;">
              <div class="text-muted small fw-semibold text-truncate">Submissions</div>
              <div class="fs-4 fw-bold text-dark lh-1 mt-1"><?= $totalSubmissions ?></div>
              <div class="text-muted" style="font-size: 0.72rem; margin-top: 2px;">
                <?= $totalApproved ?> approved &middot; <?= $totalPending ?> pending
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- ================= SECTION HEADER ================= -->
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 px-1">
        <div class="d-flex align-items-center gap-2">
          <h6 class="fw-bold mb-0 text-dark">Coursework Assignments</h6>
          <span id="adminAsgVisibleCount" class="badge bg-secondary-subtle text-secondary rounded-pill px-2.5 py-1">
            <?= $totalAssignments ?>
          </span>
        </div>
        <span class="small text-muted">
          Use <strong>Extend / Re-open</strong> to update due dates or <strong>Review &amp; Approve</strong> to mark submissions.
        </span>
      </div>

      <!-- ================= ASSIGNMENT CARDS (ZERO HORIZONTAL SCROLL) ================= -->
      <?php if (empty($assignmentList)): ?>
        <div class="card border-0 shadow-sm rounded-4 bg-white">
          <div class="card-body p-5 text-center">
            <div class="d-inline-flex align-items-center justify-content-center rounded-circle bg-light text-muted mb-3" style="width: 64px; height: 64px;">
              <i class="bi bi-clipboard-x fs-2"></i>
            </div>
            <h6 class="fw-bold text-dark mb-1">No assignments found for the selected batch</h6>
            <p class="text-muted small mb-3">Publish a new coursework assignment so students can view instructions and submit their work.</p>
            <button type="button"
                    class="btn asg-btn-maroon btn-sm rounded-pill px-4 py-2 fw-bold"
                    data-bs-toggle="modal"
                    data-bs-target="#adminCreateAssignmentModal">
              <i class="bi bi-plus-circle-fill me-1"></i> Create New Assignment
            </button>
          </div>
        </div>
      <?php else: ?>
        <div id="adminAssignmentsList" class="d-flex flex-column gap-3">
          <?php foreach ($assignmentList as $a): ?>
            <?php
              $isPast = (strtotime((string)$a['deadline']) < $nowTs);
              $submissionCount = (int)($a['submission_count'] ?? 0);
              $approvedCount = (int)($a['approved_count'] ?? 0);
              $pendingCount = max(0, $submissionCount - $approvedCount);
              $searchBlob = strtolower(trim(
                  ($a['title'] ?? '') . ' ' .
                  ($a['subject_code'] ?? '') . ' ' .
                  ($a['subject_name'] ?? '') . ' ' .
                  ($a['class_name'] ?? '') . ' ' .
                  ($a['teacher_name'] ?? '') . ' ' .
                  ($a['instructions'] ?? '')
              ));
            ?>
            <div class="card asg-item-card <?= $isPast ? 'is-closed' : '' ?>"
                 data-status="<?= $isPast ? 'closed' : 'active' ?>"
                 data-search="<?= e($searchBlob) ?>">

              <div class="card-body p-3 p-md-4">
                <!-- Title & Status Row -->
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
                  <div class="flex-grow-1" style="min-width: 0;">
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                      <?php if (!empty($a['subject_code'])): ?>
                        <span class="badge rounded-pill px-2.5 py-1 fw-semibold" style="background: #fdf2f2; color: #7A1418; border: 1px solid #f5c2c7;">
                          <?= e($a['subject_code']) ?>
                        </span>
                      <?php endif; ?>
                      <span class="small fw-semibold text-secondary"><?= e($a['subject_name']) ?></span>
                      <span class="badge bg-secondary-subtle text-secondary rounded-pill px-2.5 py-1">
                        <i class="bi bi-award me-1"></i><?= number_format((float)$a['total_marks'], 0) ?> Marks
                      </span>
                    </div>

                    <h5 class="fs-6 fw-bold text-dark mb-1"><?= e($a['title']) ?></h5>
                    <?php if (!empty($a['instructions'])): ?>
                      <p class="text-muted small mb-0">
                        <?= e(mb_strimwidth((string)$a['instructions'], 0, 180, '...')) ?>
                      </p>
                    <?php endif; ?>
                  </div>

                  <div class="flex-shrink-0">
                    <?php if ($isPast): ?>
                      <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-3 py-1.5 fw-semibold">
                        <i class="bi bi-x-circle-fill me-1"></i>Closed
                      </span>
                    <?php else: ?>
                      <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-1.5 fw-semibold">
                        <i class="bi bi-check-circle-fill me-1"></i>Active
                      </span>
                    <?php endif; ?>
                  </div>
                </div>

                <!-- Metadata Strip -->
                <div class="d-flex flex-wrap align-items-center gap-3 mt-3 pt-3 border-top border-light-subtle small">
                  <span class="asg-meta-item">
                    <i class="bi bi-collection text-secondary"></i>
                    <span class="fw-medium"><?= e($a['class_name']) ?></span>
                  </span>

                  <span class="asg-meta-item">
                    <i class="bi bi-person-badge text-primary"></i>
                    <span class="fw-semibold text-dark"><?= e($a['teacher_name']) ?></span>
                  </span>

                  <span class="asg-meta-item <?= $isPast ? 'text-danger' : 'text-dark' ?> fw-semibold">
                    <i class="bi bi-calendar-event <?= $isPast ? 'text-danger' : 'text-success' ?>"></i>
                    <span>Deadline: <?= date('M d, Y h:i A', strtotime((string)$a['deadline'])) ?></span>
                  </span>

                  <?php if (!empty($a['reference_file'])): ?>
                    <span class="d-inline-flex align-items-center gap-2 ms-md-auto">
                      <a href="index.php?page=view_assignment_file&amp;id=<?= (int)$a['id'] ?>"
                         target="_blank"
                         rel="noopener"
                         class="badge bg-primary-subtle text-primary border border-primary-subtle text-decoration-none rounded-pill px-2.5 py-1.5">
                        <i class="bi bi-paperclip me-1"></i>View Brief
                      </a>
                      <a href="index.php?page=download_assignment_file&amp;id=<?= (int)$a['id'] ?>"
                         class="badge bg-light text-dark border text-decoration-none rounded-pill px-2.5 py-1.5">
                        <i class="bi bi-download me-1"></i>Download
                      </a>
                    </span>
                  <?php endif; ?>
                </div>
              </div>

              <!-- Card Footer: Stats + Actions -->
              <div class="bg-light bg-opacity-75 border-top px-3 px-md-4 py-2.5 d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-2">
                <div class="d-flex flex-wrap align-items-center gap-2">
                  <span class="badge bg-primary rounded-pill px-2.5 py-1.5">
                    <i class="bi bi-file-earmark-arrow-up me-1"></i><?= $submissionCount ?> Submitted
                  </span>
                  <?php if ($approvedCount > 0): ?>
                    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2.5 py-1.5">
                      <i class="bi bi-patch-check-fill me-1"></i><?= $approvedCount ?> Approved
                    </span>
                  <?php endif; ?>
                  <?php if ($pendingCount > 0): ?>
                    <span class="badge bg-warning-subtle text-dark border border-warning-subtle rounded-pill px-2.5 py-1.5">
                      <i class="bi bi-hourglass-split me-1"></i><?= $pendingCount ?> Pending Review
                    </span>
                  <?php endif; ?>
                </div>

                <div class="d-flex flex-wrap align-items-center gap-2">
                  <a href="index.php?page=teacher_submissions&amp;assignment_id=<?= (int)$a['id'] ?>"
                     class="btn asg-btn-maroon btn-sm fw-semibold rounded-pill px-3">
                    <i class="bi bi-check2-square me-1"></i>Review &amp; Approve (<?= $submissionCount ?>)
                  </a>

                  <button type="button"
                          class="btn btn-sm btn-outline-warning text-dark fw-semibold rounded-pill px-3"
                          onclick="openExtendDeadlineModal('adminDeadlineModal', <?= (int)$a['id'] ?>, '<?= e(addslashes($a['title'])) ?>', '<?= date('Y-m-d\TH:i', strtotime((string)$a['deadline'])) ?>')">
                    <i class="bi bi-calendar2-plus me-1"></i><?= $isPast ? 'Re-open / Extend' : 'Extend Deadline' ?>
                  </button>

                  <?php if (AdminAccess::canDelete(isset($a['created_by']) ? (int)$a['created_by'] : null, (int)($a['teacher_id'] ?? 0))): ?>
                    <form action="index.php?page=admin_delete_assignment"
                          method="POST"
                          class="d-inline"
                          onsubmit="return confirm('Delete this assignment and all its submission records?');">
                      <?= Csrf::field() ?>
                      <input type="hidden" name="assignment_id" value="<?= (int)$a['id'] ?>">
                      <input type="hidden" name="subject_id" value="<?= (int)$a['subject_id'] ?>">
                      <input type="hidden" name="class_id" value="<?= (int)$a['class_id'] ?>">
                      <input type="hidden" name="return_to" value="assignments">
                      <input type="hidden" name="filter_class" value="<?= e($currentFilterVal) ?>">
                      <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-2.5" title="Delete Assignment" aria-label="Delete Assignment">
                        <i class="bi bi-trash3"></i>
                      </button>
                    </form>
                  <?php else: ?>
                    <span class="badge bg-white text-muted border rounded-pill px-2.5 py-1.5"
                          title="Only <?= e($a['teacher_name']) ?> can delete this assignment">
                      <i class="bi bi-lock-fill"></i>
                    </span>
                  <?php endif; ?>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>

        <!-- Empty Client-Side Filter State -->
        <div id="adminAsgNoMatch" class="card border-0 shadow-sm rounded-4 bg-white d-none">
          <div class="card-body p-5 text-center">
            <i class="bi bi-search fs-2 text-muted mb-2 d-block"></i>
            <h6 class="fw-bold text-dark mb-1">No matching assignments</h6>
            <p class="text-muted small mb-3">Try clearing your search term or switching the status filter.</p>
            <button type="button" id="adminAsgResetBtn" class="btn btn-outline-secondary btn-sm rounded-pill px-3 fw-semibold">
              <i class="bi bi-arrow-counterclockwise me-1"></i> Reset Filters
            </button>
          </div>
        </div>
      <?php endif; ?>

    </div>
  </main>
</div>

<!-- ================= MODAL 1: CREATE ASSIGNMENT ================= -->
<div class="modal fade" id="adminCreateAssignmentModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
    <form class="modal-content border-0 rounded-4 shadow overflow-hidden"
          action="index.php?page=admin_create_assignment"
          method="POST"
          enctype="multipart/form-data">
      <?= Csrf::field() ?>
      <input type="hidden" name="return_to" value="assignments">

      <div class="modal-header text-white py-3 px-4" style="background: linear-gradient(135deg, #7A1418 0%, #991b1b 100%);">
        <h6 class="modal-title fw-bold mb-0"><i class="bi bi-clipboard2-plus-fill me-2"></i>Create Coursework Assignment</h6>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>

      <div class="modal-body p-4">
        <div class="row g-3">
          <div class="col-md-12">
            <label class="form-label fw-semibold small text-secondary">Assignment Title *</label>
            <input type="text" name="title" class="form-control" placeholder="e.g. Lab 03: Database Normalization &amp; ERD" required>
          </div>

          <div class="col-md-6">
            <label class="form-label fw-semibold small text-secondary">Target Batch / Cohort *</label>
            <select name="class_id" class="form-select" required>
              <?php foreach (($classes ?? []) as $cl): ?>
                <option value="<?= (int)$cl['id'] ?>" <?= ((int)$cl['id'] === (int)($selectedClassId ?: ($activeClassId ?? 1))) ? 'selected' : '' ?>>
                  <?= e($cl['class_name']) ?> (<?= ($cl['status'] ?? '') === 'active' ? 'Active' : 'Archived' ?>)
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="col-md-6">
            <label class="form-label fw-semibold small text-secondary">Subject Module *</label>
            <select name="subject_id" class="form-select" required>
              <option value="">-- Select Subject --</option>
              <?php foreach (($subjects ?? []) as $sub): ?>
                <option value="<?= (int)$sub['id'] ?>"><?= e($sub['subject_code']) ?> - <?= e($sub['subject_name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="col-md-4">
            <label class="form-label fw-semibold small text-secondary">Posted By</label>
            <input type="text" class="form-control bg-light fw-semibold" value="<?= e(Auth::name()) ?>" readonly>
            <input type="hidden" name="teacher_id" value="<?= (int)Auth::id() ?>">
          </div>

          <div class="col-md-5">
            <label class="form-label fw-semibold small text-secondary">Submission Deadline *</label>
            <input type="datetime-local" name="deadline" class="form-control" value="<?= $defaultDeadline ?>" required>
          </div>

          <div class="col-md-3">
            <label class="form-label fw-semibold small text-secondary">Total Marks *</label>
            <input type="number" step="0.5" name="total_marks" class="form-control" value="100" required>
          </div>

          <div class="col-12">
            <label class="form-label fw-semibold small text-secondary">Assignment Instructions *</label>
            <textarea name="instructions" class="form-control" rows="4" placeholder="Write clear guidelines, deliverables, and submission instructions..." required></textarea>
          </div>

          <div class="col-12">
            <label class="form-label fw-semibold small text-secondary">Reference File / Assignment Brief (Optional)</label>
            <input type="file" name="reference_file" class="form-control" accept=".pdf,.doc,.docx,.zip,.sql,.txt">
            <small class="text-muted">PDF, Word document, SQL file, or starter ZIP archive (max 25MB).</small>
          </div>

          <div class="col-12">
            <input type="hidden" name="email_prompt_present" value="1">
            <div class="form-check form-switch bg-light border rounded-3 px-3 py-2.5 d-flex align-items-center justify-content-between">
              <div>
                <label class="form-check-label fw-semibold text-dark small mb-0" for="adminAsgNotifyEmail">
                  <i class="bi bi-envelope-check text-primary me-1"></i> Notify enrolled students via Email
                </label>
                <div class="text-muted" style="font-size: 0.74rem;">
                  <?= EmailSettings::isCategoryEnabled('assignment') ? 'Uncheck to publish assignment silently without emailing students.' : 'Currently disabled globally in Email Settings.' ?>
                </div>
              </div>
              <input class="form-check-input ms-2" type="checkbox" role="switch" id="adminAsgNotifyEmail" name="send_email_notification" value="1" <?= EmailSettings::shouldDefaultCheckAction('assignment') ? 'checked' : '' ?> <?= !EmailSettings::isCategoryEnabled('assignment') ? 'disabled' : '' ?>>
            </div>
          </div>
        </div>
      </div>

      <div class="modal-footer bg-light border-top px-4 py-2.5">
        <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn asg-btn-maroon btn-sm rounded-pill px-4 fw-bold">
          <i class="bi bi-send-check-fill me-1"></i> Publish Assignment
        </button>
      </div>
    </form>
  </div>
</div>

<!-- ================= MODAL 2: EXTEND / CHANGE DEADLINE ================= -->
<div class="modal fade" id="adminDeadlineModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form class="modal-content border-0 rounded-4 shadow overflow-hidden"
          action="index.php?page=admin_update_assignment_deadline"
          method="POST">
      <?= Csrf::field() ?>
      <input type="hidden" name="assignment_id" value="" data-deadline-id>
      <input type="hidden" name="return_to" value="assignments">
      <input type="hidden" name="filter_class" value="<?= e($currentFilterVal) ?>">

      <div class="modal-header bg-light border-bottom py-3 px-4">
        <h6 class="modal-title fw-bold text-dark mb-0"><i class="bi bi-calendar2-range text-warning me-2"></i>Extend / Update Assignment Deadline</h6>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>

      <div class="modal-body p-4">
        <div class="mb-3">
          <label class="form-label fw-semibold small text-secondary">Assignment</label>
          <input type="text" class="form-control bg-light fw-bold" readonly data-deadline-title>
        </div>

        <div class="mb-3">
          <label class="form-label fw-semibold small text-secondary">Quick Extend Options</label>
          <div class="d-flex flex-wrap gap-2">
            <button type="button" class="btn btn-outline-primary btn-sm rounded-pill px-3 fw-semibold" onclick="applyDeadlineExtension('#adminDeadlineInput', 1)">+24 Hours</button>
            <button type="button" class="btn btn-outline-primary btn-sm rounded-pill px-3 fw-semibold" onclick="applyDeadlineExtension('#adminDeadlineInput', 3)">+3 Days</button>
            <button type="button" class="btn btn-outline-primary btn-sm rounded-pill px-3 fw-semibold" onclick="applyDeadlineExtension('#adminDeadlineInput', 7)">+1 Week</button>
          </div>
        </div>

        <div class="mb-2">
          <label class="form-label fw-semibold small text-secondary">New Deadline Date &amp; Time *</label>
          <input type="datetime-local" name="deadline" id="adminDeadlineInput" class="form-control" required data-deadline-input>
          <small class="text-muted">Closed assignments are automatically re-opened as Active when extended to a future date.</small>
        </div>
      </div>

      <div class="modal-footer bg-light border-top px-4 py-2.5">
        <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-warning btn-sm rounded-pill px-4 fw-bold text-dark">
          <i class="bi bi-check2-circle me-1"></i> Save New Deadline
        </button>
      </div>
    </form>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
  var searchInput = document.getElementById('adminAsgSearch');
  var filterButtons = document.querySelectorAll('.asg-filter-pill[data-status-filter]');
  var cards = document.querySelectorAll('#adminAssignmentsList .asg-item-card');
  var visibleCount = document.getElementById('adminAsgVisibleCount');
  var noMatch = document.getElementById('adminAsgNoMatch');
  var resetBtn = document.getElementById('adminAsgResetBtn');
  var currentStatus = 'all';

  function applyFilters() {
    if (!cards.length) return;
    var query = (searchInput ? searchInput.value : '').trim().toLowerCase();
    var shown = 0;

    cards.forEach(function (card) {
      var status = card.getAttribute('data-status') || '';
      var haystack = card.getAttribute('data-search') || '';
      var matchesStatus = (currentStatus === 'all' || status === currentStatus);
      var matchesQuery = (!query || haystack.indexOf(query) !== -1);
      var show = matchesStatus && matchesQuery;
      card.classList.toggle('d-none', !show);
      if (show) shown++;
    });

    if (visibleCount) visibleCount.textContent = String(shown);
    if (noMatch) noMatch.classList.toggle('d-none', shown > 0);
  }

  filterButtons.forEach(function (btn) {
    btn.addEventListener('click', function () {
      currentStatus = btn.getAttribute('data-status-filter') || 'all';
      filterButtons.forEach(function (b) { b.classList.toggle('active', b === btn); });
      applyFilters();
    });
  });

  if (searchInput) {
    searchInput.addEventListener('input', applyFilters);
  }

  if (resetBtn) {
    resetBtn.addEventListener('click', function () {
      currentStatus = 'all';
      if (searchInput) searchInput.value = '';
      filterButtons.forEach(function (b) {
        b.classList.toggle('active', b.getAttribute('data-status-filter') === 'all');
      });
      applyFilters();
    });
  }
});
</script>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
