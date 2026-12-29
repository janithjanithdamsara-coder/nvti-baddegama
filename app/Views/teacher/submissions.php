<?php
require_once __DIR__ . '/../layouts/header.php';
require_once __DIR__ . '/../layouts/navbar.php';

$submittedCount = count($submissions ?? []);
$approvedMarkedCount = 0;
$pendingReviewCount = 0;
$revisionCount = 0;
foreach (($submissions ?? []) as $s) {
    if (in_array($s['status'], ['graded', 'approved'], true)) $approvedMarkedCount++;
    elseif ($s['status'] === 'resubmit_required') $revisionCount++;
    else $pendingReviewCount++;
}
$missingCount = count($missingStudents ?? []);
?>

<div class="app-wrapper">
  <?php require_once __DIR__ . '/../layouts/sidebar.php'; ?>

  <main class="main-content">
    <div class="container-fluid">
      <?= Flash::render() ?>

      <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
          <h4 class="fw-bold mb-1 text-dark"><i class="bi bi-clipboard-check-fill text-primary me-2"></i>Review Submissions, Approve &amp; Mark</h4>
          <p class="text-muted small mb-0">Preview student answers inline, approve &amp; award marks, or request revisions with clear feedback.</p>
        </div>

        <!-- Assignment Filter Dropdown -->
        <form action="index.php" method="GET" class="d-flex flex-wrap align-items-center gap-2">
          <input type="hidden" name="page" value="teacher_submissions">
          <select name="assignment_id" class="form-select form-select-sm" style="min-width:240px;" onchange="this.form.submit()">
            <?php foreach ($teacherAssignments as $ta): ?>
              <option value="<?= (int)$ta['id'] ?>" <?= ((int)$ta['id'] === (int)$assignmentId) ? 'selected' : '' ?>>
                <?= e($ta['subject_code']) ?>: <?= e($ta['title']) ?> (<?= e($ta['class_name']) ?>)
              </option>
            <?php endforeach; ?>
          </select>
          <a href="index.php?page=<?= in_array(Auth::role(), ['admin', 'master'], true) ? 'admin_assignments' : 'teacher_assignments' ?>" class="btn btn-sm btn-outline-secondary rounded-pill px-3">
            <i class="bi bi-arrow-left me-1"></i> Back
          </a>
        </form>
      </div>

      <?php if ($selectedAssignment): ?>
        <!-- Assignment Info Banner -->
        <div class="card border-0 shadow-sm rounded-4 mb-4 p-3 p-md-4 bg-white">
          <div class="d-flex flex-column flex-lg-row justify-content-between align-items-start align-items-lg-center gap-3">
            <div>
              <span class="badge rounded-pill text-white mb-1" style="background:#7A1418;">Active Assignment Details</span>
              <h5 class="fw-bold text-dark mb-1"><?= e($selectedAssignment['title']) ?></h5>
              <div class="small text-muted">
                <i class="bi bi-calendar-check me-1"></i> Deadline: <strong><?= date('M d, Y h:i A', strtotime($selectedAssignment['deadline'])) ?></strong> &bull;
                <i class="bi bi-award me-1 ms-1"></i> Max Marks: <strong><?= number_format((float)$selectedAssignment['total_marks'], 0) ?></strong>
              </div>
            </div>

            <?php if (!empty($selectedAssignment['reference_file'])): ?>
              <div class="d-flex flex-wrap gap-2">
                <a href="index.php?page=view_assignment_file&amp;id=<?= (int)$selectedAssignment['id'] ?>" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-semibold">
                  <i class="bi bi-eye-fill me-1"></i> View Brief
                </a>
                <a href="index.php?page=download_assignment_file&amp;id=<?= (int)$selectedAssignment['id'] ?>" class="btn btn-sm btn-outline-secondary rounded-pill px-3 fw-semibold">
                  <i class="bi bi-download me-1"></i> Download Brief
                </a>
              </div>
            <?php endif; ?>
          </div>

          <!-- 4 Summary KPI Pills -->
          <div class="row g-2 mt-3 pt-3 border-top text-center">
            <div class="col-6 col-md-3">
              <div class="p-2 rounded-3 bg-primary-subtle border border-primary-subtle">
                <div class="fs-5 fw-bold text-primary"><?= $submittedCount ?></div>
                <small class="text-muted fw-semibold">Total Submitted</small>
              </div>
            </div>
            <div class="col-6 col-md-3">
              <div class="p-2 rounded-3 bg-success-subtle border border-success-subtle">
                <div class="fs-5 fw-bold text-success"><?= $approvedMarkedCount ?></div>
                <small class="text-muted fw-semibold">Approved / Marked</small>
              </div>
            </div>
            <div class="col-6 col-md-3">
              <div class="p-2 rounded-3 bg-warning-subtle border border-warning-subtle">
                <div class="fs-5 fw-bold text-warning-emphasis"><?= $pendingReviewCount ?><?= $revisionCount > 0 ? " (+{$revisionCount} rev)" : '' ?></div>
                <small class="text-muted fw-semibold">Pending Review</small>
              </div>
            </div>
            <div class="col-6 col-md-3">
              <div class="p-2 rounded-3 bg-light border">
                <div class="fs-5 fw-bold text-danger"><?= $missingCount ?></div>
                <small class="text-muted fw-semibold">Not Yet Submitted</small>
              </div>
            </div>
          </div>
        </div>

        <!-- Submissions List -->
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden bg-white mb-4">
          <div class="table-responsive">
            <table class="table table-hover table-custom mb-0 align-middle">
              <thead>
                <tr>
                  <th>Student</th>
                  <th>Submitted File</th>
                  <th>Submitted Time</th>
                  <th>Status</th>
                  <th>Marks</th>
                  <th>Feedback</th>
                  <th class="text-end">Action</th>
                </tr>
              </thead>
              <tbody>
                <?php if (empty($submissions)): ?>
                  <tr>
                    <td colspan="7" class="text-center py-5 text-muted">
                      <i class="bi bi-inbox fs-1 d-block mb-2 text-secondary"></i>
                      No students have submitted answers for this assignment yet.
                    </td>
                  </tr>
                <?php else: ?>
                  <?php foreach ($submissions as $sub): ?>
                    <tr>
                      <td>
                        <div class="fw-bold text-dark"><?= e($sub['student_name']) ?></div>
                        <span class="badge bg-light text-dark border small"><?= e($sub['student_code'] ?: 'Student') ?></span>
                        <div class="text-muted" style="font-size:0.75rem;"><?= e($sub['student_email']) ?></div>
                      </td>
                      <td>
                        <div class="small fw-semibold text-dark text-truncate mb-1" style="max-width:220px;" title="<?= e($sub['original_filename']) ?>">
                          <i class="bi bi-file-earmark-text text-primary me-1"></i><?= e($sub['original_filename']) ?>
                        </div>
                        <div class="d-flex flex-wrap gap-1">
                          <a href="index.php?page=view_submission&amp;id=<?= (int)$sub['id'] ?>" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary rounded-pill px-2.5 py-0 fw-semibold">
                            <i class="bi bi-eye me-1"></i> View
                          </a>
                          <a href="index.php?page=download_submission&amp;id=<?= (int)$sub['id'] ?>" class="btn btn-sm btn-outline-secondary rounded-pill px-2.5 py-0 fw-semibold">
                            <i class="bi bi-download me-1"></i> Download
                          </a>
                        </div>
                        <?php if (!empty($sub['student_comment'])): ?>
                          <div class="small text-muted mt-1 fst-italic">"<?= e($sub['student_comment']) ?>"</div>
                        <?php endif; ?>
                      </td>
                      <td>
                        <span class="small fw-semibold"><?= date('M d, Y h:i A', strtotime($sub['submitted_at'])) ?></span>
                        <?php if (!empty($sub['is_late'])): ?>
                          <div><span class="badge bg-danger text-white" style="font-size:0.65rem;">LATE</span></div>
                        <?php endif; ?>
                      </td>
                      <td>
                        <?php if ($sub['status'] === 'graded'): ?>
                          <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill"><i class="bi bi-patch-check-fill me-1"></i>Approved &amp; Marked</span>
                        <?php elseif ($sub['status'] === 'approved'): ?>
                          <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle rounded-pill"><i class="bi bi-check-circle-fill me-1"></i>Approved (Reviewed)</span>
                        <?php elseif ($sub['status'] === 'resubmit_required'): ?>
                          <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle rounded-pill"><i class="bi bi-arrow-repeat me-1"></i>Revision Req.</span>
                        <?php else: ?>
                          <span class="badge bg-secondary-subtle text-secondary border rounded-pill">Pending Review</span>
                        <?php endif; ?>
                        <?php if (!empty($sub['graded_by_name'])): ?>
                          <div class="text-muted mt-1" style="font-size:0.7rem;">By <?= e($sub['graded_by_name']) ?></div>
                        <?php endif; ?>
                      </td>
                      <td>
                        <?php if ($sub['marks'] !== null): ?>
                          <strong class="text-success fs-6"><?= e($sub['marks']) ?></strong>
                          <span class="text-muted small">/ <?= number_format((float)$selectedAssignment['total_marks'], 0) ?></span>
                        <?php else: ?>
                          <span class="text-muted small">—</span>
                        <?php endif; ?>
                      </td>
                      <td style="max-width:220px;">
                        <span class="small text-secondary"><?= !empty($sub['feedback']) ? nl2br(e($sub['feedback'])) : '<span class="text-muted">None yet</span>' ?></span>
                      </td>
                      <td class="text-end">
                        <button type="button" class="btn btn-sm btn-danger rounded-pill px-3 fw-semibold" style="background:#7A1418;border-color:#7A1418;" data-bs-toggle="modal" data-bs-target="#gradeModal<?= (int)$sub['id'] ?>">
                          <i class="bi bi-check2-square me-1"></i> Review / Mark
                        </button>
                      </td>
                    </tr>

                    <!-- Review / Approve & Mark Modal -->
                    <div class="modal fade" id="gradeModal<?= (int)$sub['id'] ?>" tabindex="-1" aria-hidden="true">
                      <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
                        <form action="index.php?page=teacher_grade_submission" method="POST" class="modal-content border-0 shadow rounded-4 overflow-hidden">
                          <?= Csrf::field() ?>
                          <input type="hidden" name="submission_id" value="<?= (int)$sub['id'] ?>">
                          <input type="hidden" name="assignment_id" value="<?= (int)$selectedAssignment['id'] ?>">

                          <div class="modal-header text-white py-3" style="background:#7A1418;">
                            <h5 class="modal-title fw-bold"><i class="bi bi-patch-check-fill me-2 text-warning"></i>Review &amp; Approve Submission</h5>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                          </div>

                          <div class="modal-body p-4 text-start">
                            <div class="p-3 bg-light rounded-3 mb-3 d-flex justify-content-between align-items-center gap-2">
                              <div>
                                <div class="fw-bold text-dark"><?= e($sub['student_name']) ?> (<?= e($sub['student_code'] ?: 'Student') ?>)</div>
                                <div class="small text-muted"><?= e($sub['original_filename']) ?></div>
                              </div>
                              <a href="index.php?page=view_submission&amp;id=<?= (int)$sub['id'] ?>" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary rounded-pill px-3 flex-shrink-0">
                                <i class="bi bi-eye me-1"></i> Preview
                              </a>
                            </div>

                            <div class="mb-3">
                              <label class="form-label fw-semibold small text-secondary">Review Action / Status *</label>
                              <select name="status" class="form-select js-review-status" data-marks-wrap="marksWrap<?= (int)$sub['id'] ?>" required>
                                <option value="graded" <?= ($sub['status'] === 'graded' || $sub['status'] === 'submitted') ? 'selected' : '' ?>>Approve &amp; Award Marks (Locks Submission)</option>
                                <option value="approved" <?= ($sub['status'] === 'approved') ? 'selected' : '' ?>>Approve Only — Reviewed (Marks Pending, Locks Submission)</option>
                                <option value="resubmit_required" <?= ($sub['status'] === 'resubmit_required') ? 'selected' : '' ?>>Request Revision (Unlock so Student Can Re-upload)</option>
                              </select>
                            </div>

                            <div class="mb-3" id="marksWrap<?= (int)$sub['id'] ?>">
                              <label class="form-label fw-semibold small text-secondary">Award Marks (Max: <?= number_format((float)$selectedAssignment['total_marks'], 0) ?>) <span class="js-marks-req-hint text-danger">*</span></label>
                              <input type="number" step="0.5" min="0" max="<?= e($selectedAssignment['total_marks']) ?>" name="marks" class="form-control js-marks-input" value="<?= e($sub['marks'] ?? '') ?>">
                            </div>

                            <div class="mb-0">
                              <label class="form-label fw-semibold small text-secondary">Lecturer Feedback / Corrections</label>
                              <textarea name="feedback" class="form-control" rows="3" placeholder="Praise, corrections, or what the student needs to fix..."><?= e($sub['feedback'] ?? '') ?></textarea>
                            </div>
                          </div>

                          <div class="modal-footer bg-light py-2 px-4">
                            <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-success btn-sm px-4 rounded-pill fw-bold">Save Review</button>
                          </div>
                        </form>
                      </div>
                    </div>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>

        <!-- Not Yet Submitted Students Card -->
        <div class="card border-0 shadow-sm rounded-4 bg-white overflow-hidden">
          <div class="card-header bg-white border-bottom py-3 px-4 d-flex justify-content-between align-items-center">
            <h6 class="fw-bold text-dark mb-0"><i class="bi bi-person-exclamation text-danger me-2"></i>Not Yet Submitted Students</h6>
            <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill"><?= $missingCount ?> Student(s)</span>
          </div>
          <div class="card-body p-3">
            <?php if (empty($missingStudents)): ?>
              <div class="text-center text-success small py-2 fw-semibold">
                <i class="bi bi-check-circle-fill me-1"></i> Every active student in this batch has submitted!
              </div>
            <?php else: ?>
              <div class="row g-2">
                <?php foreach ($missingStudents as $ms): ?>
                  <div class="col-12 col-md-6 col-xl-4">
                    <div class="p-2 px-3 rounded-3 border bg-light d-flex justify-content-between align-items-center gap-2 small">
                      <div class="min-w-0">
                        <div class="fw-semibold text-dark text-truncate"><?= e($ms['name']) ?></div>
                        <div class="text-muted" style="font-size:0.72rem;"><?= e($ms['student_code'] ?: $ms['email']) ?></div>
                      </div>
                      <span class="badge bg-secondary-subtle text-secondary flex-shrink-0">Pending</span>
                    </div>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </div>
        </div>
      <?php else: ?>
        <div class="card border-0 shadow-sm rounded-4 p-5 text-center text-muted bg-white">
          <i class="bi bi-journal-x fs-1 mb-2 text-secondary"></i>
          <h5>No Assignments Created Yet</h5>
          <p class="small">Create an assignment first to view and approve student submissions.</p>
          <a href="index.php?page=teacher_assignments" class="btn btn-primary btn-sm px-4 rounded-pill">Go to Assignments</a>
        </div>
      <?php endif; ?>

    </div>
  </main>
</div>

<script>
  document.querySelectorAll('.js-review-status').forEach(function (sel) {
    function sync() {
      var wrap = document.getElementById(sel.getAttribute('data-marks-wrap'));
      if (!wrap) return;
      var inp = wrap.querySelector('.js-marks-input');
      var hint = wrap.querySelector('.js-marks-req-hint');
      if (sel.value === 'graded') {
        wrap.classList.remove('d-none');
        if (inp) inp.required = true;
        if (hint) hint.textContent = '*';
      } else if (sel.value === 'approved') {
        wrap.classList.remove('d-none');
        if (inp) inp.required = false;
        if (hint) hint.textContent = '(Optional)';
      } else {
        wrap.classList.add('d-none');
        if (inp) inp.required = false;
      }
    }
    sel.addEventListener('change', sync);
    sync();
  });
</script>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
