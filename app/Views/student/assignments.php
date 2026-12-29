<?php
require_once __DIR__ . '/../layouts/header.php';
require_once __DIR__ . '/../layouts/navbar.php';
?>

<div class="app-wrapper">
  <?php require_once __DIR__ . '/../layouts/sidebar.php'; ?>

  <main class="main-content">
    <div class="container-fluid">
      <?= Flash::render() ?>

      <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
          <h4 class="fw-bold mb-1 text-dark"><i class="bi bi-pencil-square text-primary me-2"></i>My Coursework &amp; Assignments</h4>
          <p class="text-muted small mb-0">View lecturer briefs, upload or update your answers, and track approval &amp; marks.</p>
        </div>
      </div>

      <div class="row g-4">
        <?php if (empty($assignments)): ?>
          <div class="col-12">
            <div class="card border-0 shadow-sm rounded-4 p-5 text-center text-muted">
              <i class="bi bi-journal-check fs-1 mb-2 text-secondary"></i>
              <h5>No assignments currently scheduled</h5>
              <p class="small mb-0">Check back later or review your study materials.</p>
            </div>
          </div>
        <?php else: ?>
          <?php foreach ($assignments as $a): ?>
            <?php
              $isSubmitted = !empty($a['submission_id']);
              $status = (string)($a['submission_status'] ?? '');
              $isGraded = ($status === 'graded');
              $isApproved = ($status === 'approved');
              $isLocked = ($isGraded || $isApproved);
              $isResubmit = ($status === 'resubmit_required');
              $isDeadlinePassed = (strtotime($a['deadline']) < time());
              $hasBrief = !empty($a['reference_file']);
              $pct = ($isGraded && (float)$a['total_marks'] > 0) ? round(((float)$a['marks'] / (float)$a['total_marks']) * 100, 1) : null;
            ?>
            <div class="col-lg-6">
              <div class="card border-0 shadow-sm rounded-4 h-100 d-flex flex-column justify-content-between overflow-hidden">
                <div>
                  <div class="card-header bg-white py-3 px-3 px-md-4 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                      <span class="badge bg-primary-subtle text-primary border border-primary-subtle mb-1"><?= e($a['subject_code']) ?></span>
                      <h5 class="fw-bold mb-0 text-dark"><?= e($a['title']) ?></h5>
                    </div>

                    <div>
                      <?php if ($isGraded): ?>
                        <span class="badge bg-success px-2.5 py-1.5 rounded-pill"><i class="bi bi-patch-check-fill me-1"></i> Approved &amp; Marked</span>
                      <?php elseif ($isApproved): ?>
                        <span class="badge bg-info text-dark px-2.5 py-1.5 rounded-pill"><i class="bi bi-check-circle-fill me-1"></i> Approved (Reviewed)</span>
                      <?php elseif ($isResubmit): ?>
                        <span class="badge bg-warning text-dark px-2.5 py-1.5 rounded-pill"><i class="bi bi-arrow-repeat me-1"></i> Revision Required</span>
                      <?php elseif ($isSubmitted): ?>
                        <span class="badge bg-primary px-2.5 py-1.5 rounded-pill"><i class="bi bi-hourglass-split me-1"></i> Pending Review</span>
                      <?php elseif ($isDeadlinePassed): ?>
                        <span class="badge bg-danger px-2.5 py-1.5 rounded-pill"><i class="bi bi-x-circle-fill me-1"></i> Deadline Passed</span>
                      <?php else: ?>
                        <span class="badge bg-secondary-subtle text-secondary px-2.5 py-1.5 rounded-pill">Pending Submission</span>
                      <?php endif; ?>
                    </div>
                  </div>

                  <div class="card-body p-4">
                    <!-- 3-Step Visual Progress Tracker -->
                    <div class="d-flex align-items-center justify-content-between gap-1 mb-3 p-2 rounded-3 bg-light border text-center" style="font-size:0.7rem;">
                      <div class="flex-fill fw-bold text-success">
                        <i class="bi bi-check-circle-fill me-1"></i>1. Brief
                      </div>
                      <i class="bi bi-chevron-right text-muted"></i>
                      <div class="flex-fill fw-bold <?= $isSubmitted ? 'text-success' : 'text-muted' ?>">
                        <i class="bi <?= $isSubmitted ? 'bi-check-circle-fill' : 'bi-circle' ?> me-1"></i>2. Submitted
                      </div>
                      <i class="bi bi-chevron-right text-muted"></i>
                      <div class="flex-fill fw-bold <?= $isLocked ? 'text-success' : ($isResubmit ? 'text-warning-emphasis' : ($isSubmitted ? 'text-primary' : 'text-muted')) ?>">
                        <?php if ($isLocked): ?>
                          <i class="bi bi-patch-check-fill me-1"></i>3. <?= $isGraded ? 'Approved & Marked' : 'Approved' ?>
                        <?php elseif ($isResubmit): ?>
                          <i class="bi bi-exclamation-circle-fill me-1"></i>3. Revision Needed
                        <?php elseif ($isSubmitted): ?>
                          <i class="bi bi-hourglass-split me-1"></i>3. Pending Review
                        <?php else: ?>
                          <i class="bi bi-circle me-1"></i>3. Approval
                        <?php endif; ?>
                      </div>
                    </div>

                    <div class="d-flex flex-wrap justify-content-between gap-2 small text-muted mb-3 pb-2 border-bottom">
                      <div><i class="bi bi-person me-1"></i> Lecturer: <strong><?= e($a['teacher_name']) ?></strong></div>
                      <div><i class="bi bi-award me-1"></i> Max Marks: <strong><?= number_format((float)$a['total_marks'], 0) ?></strong></div>
                      <div><i class="bi bi-calendar-event me-1"></i> Deadline: <strong class="<?= $isDeadlinePassed ? 'text-danger' : 'text-dark' ?>"><?= date('M d, Y h:i A', strtotime($a['deadline'])) ?></strong></div>
                    </div>

                    <div class="mb-3">
                      <label class="fw-semibold small text-dark d-block mb-1">Instructions:</label>
                      <div class="p-3 bg-light rounded-3 small text-secondary">
                        <?= nl2br(e($a['instructions'])) ?>
                      </div>
                    </div>

                    <!-- Lecturer Assignment Brief / Attachment -->
                    <?php if ($hasBrief): ?>
                      <div class="p-3 rounded-3 border bg-primary-subtle border-primary-subtle mb-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <div class="d-flex align-items-center gap-2 min-w-0">
                          <i class="bi bi-file-earmark-text-fill text-primary fs-4 flex-shrink-0"></i>
                          <div class="min-w-0">
                            <div class="small fw-bold text-dark">Assignment Question / Brief File</div>
                            <div class="text-muted text-truncate" style="font-size:0.74rem;max-width:220px;"><?= e(basename((string)$a['reference_file'])) ?></div>
                          </div>
                        </div>
                        <div class="d-flex gap-1 flex-shrink-0">
                          <a href="index.php?page=view_assignment_file&amp;id=<?= (int)$a['id'] ?>" target="_blank" rel="noopener" class="btn btn-sm btn-primary rounded-pill px-3 fw-semibold">
                            <i class="bi bi-eye-fill me-1"></i> View
                          </a>
                          <a href="index.php?page=download_assignment_file&amp;id=<?= (int)$a['id'] ?>" class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-semibold">
                            <i class="bi bi-download me-1"></i> Download
                          </a>
                        </div>
                      </div>
                    <?php endif; ?>

                    <!-- Approval / Marks / Revision Status Banner -->
                    <?php if ($isGraded): ?>
                      <div class="alert alert-success border-success-subtle shadow-2xs p-3 rounded-3 mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                          <strong class="text-success"><i class="bi bi-patch-check-fill me-1"></i> Approved &amp; Marked</strong>
                          <span class="fs-5 fw-bold text-success">
                            <?= e($a['marks']) ?> / <?= number_format((float)$a['total_marks'], 0) ?>
                            <?php if ($pct !== null): ?><span class="fs-6 fw-semibold">(<?= e($pct) ?>%)</span><?php endif; ?>
                          </span>
                        </div>
                        <?php if (!empty($a['graded_by_name']) || !empty($a['graded_at'])): ?>
                          <div class="small text-muted mb-1">
                            Reviewed by <strong><?= e($a['graded_by_name'] ?: $a['teacher_name']) ?></strong>
                            <?php if (!empty($a['graded_at'])): ?> on <?= date('M d, Y h:i A', strtotime((string)$a['graded_at'])) ?><?php endif; ?>
                          </div>
                        <?php endif; ?>
                        <?php if (!empty($a['feedback'])): ?>
                          <div class="small mt-1 text-dark"><strong>Lecturer Feedback:</strong> <?= nl2br(e($a['feedback'])) ?></div>
                        <?php endif; ?>
                      </div>
                    <?php elseif ($isApproved): ?>
                      <div class="alert alert-info border-info-subtle shadow-2xs p-3 rounded-3 mb-3">
                        <div class="fw-bold text-info-emphasis mb-1">
                          <i class="bi bi-check-circle-fill me-1"></i> Approved &amp; Reviewed by Lecturer
                          <span class="badge bg-white text-dark border ms-1 fw-normal">Marks Pending</span>
                        </div>
                        <?php if (!empty($a['graded_by_name']) || !empty($a['graded_at'])): ?>
                          <div class="small text-muted mb-1">
                            Approved by <strong><?= e($a['graded_by_name'] ?: $a['teacher_name']) ?></strong>
                            <?php if (!empty($a['graded_at'])): ?> on <?= date('M d, Y h:i A', strtotime((string)$a['graded_at'])) ?><?php endif; ?>
                          </div>
                        <?php endif; ?>
                        <?php if (!empty($a['feedback'])): ?>
                          <div class="small text-dark"><strong>Lecturer Remarks:</strong> <?= nl2br(e($a['feedback'])) ?></div>
                        <?php endif; ?>
                      </div>
                    <?php elseif ($isResubmit): ?>
                      <div class="alert alert-warning border-warning shadow-2xs p-3 rounded-3 mb-3">
                        <div class="fw-bold text-dark mb-1"><i class="bi bi-exclamation-triangle-fill text-danger me-1"></i> Revision Required — Please Fix &amp; Re-upload</div>
                        <?php if (!empty($a['feedback'])): ?>
                          <div class="small text-dark"><strong>Corrections / Feedback:</strong> <?= nl2br(e($a['feedback'])) ?></div>
                        <?php else: ?>
                          <div class="small text-dark">Your lecturer requested an updated submission. Please review and re-upload your corrected file.</div>
                        <?php endif; ?>
                      </div>
                    <?php elseif ($isSubmitted): ?>
                      <div class="alert alert-light border shadow-2xs p-2.5 px-3 rounded-3 mb-3 small text-primary">
                        <i class="bi bi-hourglass-split me-1"></i> <strong>Submitted — Waiting for Lecturer Review &amp; Approval.</strong> You can still view, change, or remove your file until it is approved.
                      </div>
                    <?php endif; ?>

                    <!-- Student's Existing Submission Box -->
                    <?php if ($isSubmitted): ?>
                      <div class="p-3 bg-light border rounded-3 mb-0">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                          <small class="text-muted fw-semibold">Your Submitted Answer:</small>
                          <span class="small text-muted">
                            <?= date('M d, Y h:i A', strtotime($a['submitted_at'])) ?>
                            <?php if (!empty($a['is_late'])): ?><span class="badge bg-danger ms-1" style="font-size:0.65rem;">LATE</span><?php endif; ?>
                          </span>
                        </div>
                        <div class="fw-semibold small text-primary text-truncate mb-2">
                          <i class="bi bi-file-earmark-check-fill me-1"></i> <?= e($a['sub_orig_name']) ?>
                        </div>
                        <?php if (!empty($a['student_comment'])): ?>
                          <div class="small text-muted mb-2 fst-italic">"<?= e($a['student_comment']) ?>"</div>
                        <?php endif; ?>

                        <div class="d-flex flex-wrap gap-1.5">
                          <a href="index.php?page=view_submission&amp;id=<?= (int)$a['submission_id'] ?>" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary rounded-pill px-2.5 py-0.5 fw-semibold">
                            <i class="bi bi-eye me-1"></i> View
                          </a>
                          <a href="index.php?page=download_submission&amp;id=<?= (int)$a['submission_id'] ?>" class="btn btn-sm btn-outline-secondary rounded-pill px-2.5 py-0.5 fw-semibold">
                            <i class="bi bi-download me-1"></i> Download
                          </a>
                          <?php if (!$isLocked): ?>
                            <button type="button" class="btn btn-sm btn-outline-dark rounded-pill px-2.5 py-0.5 fw-semibold" data-bs-toggle="modal" data-bs-target="#submitModal<?= (int)$a['id'] ?>">
                              <i class="bi bi-pencil-square me-1"></i> Change / Edit
                            </button>
                            <form action="index.php?page=student_delete_submission" method="POST" class="d-inline" onsubmit="return confirm('Remove your uploaded answer? You can upload a new one afterwards.');">
                              <?= Csrf::field() ?>
                              <input type="hidden" name="submission_id" value="<?= (int)$a['submission_id'] ?>">
                              <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-2.5 py-0.5 fw-semibold">
                                <i class="bi bi-trash3 me-1"></i> Delete
                              </button>
                            </form>
                          <?php endif; ?>
                        </div>
                      </div>
                    <?php endif; ?>
                  </div>
                </div>

                <div class="card-footer bg-light p-3 border-top">
                  <?php if ($isLocked): ?>
                    <button type="button" class="btn btn-success w-100 fw-bold rounded-pill" disabled>
                      <i class="bi bi-lock-fill me-1"></i> <?= $isGraded ? 'Approved &amp; Marked (Locked)' : 'Approved by Lecturer (Locked)' ?>
                    </button>
                  <?php elseif ($isResubmit): ?>
                    <button type="button" class="btn btn-warning text-dark w-100 fw-bold rounded-pill" data-bs-toggle="modal" data-bs-target="#submitModal<?= (int)$a['id'] ?>">
                      <i class="bi bi-arrow-repeat me-1"></i> Upload Corrected Answer
                    </button>
                  <?php elseif ($isSubmitted): ?>
                    <button type="button" class="btn btn-outline-primary w-100 fw-bold rounded-pill" data-bs-toggle="modal" data-bs-target="#submitModal<?= (int)$a['id'] ?>">
                      <i class="bi bi-arrow-repeat me-1"></i> Change / Replace My Submission
                    </button>
                  <?php else: ?>
                    <button type="button" class="btn btn-danger w-100 fw-bold rounded-pill" style="background:#7A1418;border-color:#7A1418;" data-bs-toggle="modal" data-bs-target="#submitModal<?= (int)$a['id'] ?>">
                      <i class="bi bi-cloud-arrow-up-fill me-1"></i> Upload Assignment Answer
                    </button>
                  <?php endif; ?>
                </div>
              </div>
            </div>

            <!-- Submit / Edit Modal (only rendered if not locked) -->
            <?php if (!$isLocked): ?>
              <div class="modal fade" id="submitModal<?= (int)$a['id'] ?>" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
                  <form action="index.php?page=student_submit_assignment" method="POST" enctype="multipart/form-data" class="modal-content border-0 shadow rounded-4 overflow-hidden">
                    <?= Csrf::field() ?>
                    <input type="hidden" name="assignment_id" value="<?= (int)$a['id'] ?>">

                    <div class="modal-header text-white py-3" style="background:#7A1418;">
                      <h5 class="modal-title fw-bold">
                        <i class="bi <?= $isSubmitted ? 'bi-pencil-square' : 'bi-cloud-arrow-up-fill' ?> me-2 text-warning"></i>
                        <?= $isResubmit ? 'Upload Corrected Answer' : ($isSubmitted ? 'Change / Update Submission' : 'Submit Assignment') ?>
                      </h5>
                      <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>

                    <div class="modal-body p-4 text-start">
                      <div class="p-3 bg-light rounded-3 mb-3">
                        <strong class="text-dark d-block"><?= e($a['title']) ?></strong>
                        <small class="text-muted">Deadline: <?= date('M d, Y h:i A', strtotime($a['deadline'])) ?></small>
                        <?php if ($isSubmitted): ?>
                          <div class="small text-primary mt-1"><i class="bi bi-file-earmark-check me-1"></i>Current file: <strong><?= e($a['sub_orig_name']) ?></strong></div>
                        <?php endif; ?>
                      </div>

                      <?php if ($isDeadlinePassed): ?>
                        <div class="alert alert-warning py-2 small mb-3">
                          <i class="bi bi-exclamation-triangle-fill me-1"></i> The deadline has passed. Uploads will be marked as a <strong>Late Submission</strong>.
                        </div>
                      <?php endif; ?>

                      <div class="mb-3">
                        <label class="form-label fw-semibold small text-secondary">
                          <?= $isSubmitted ? 'Replace Answer File (Optional — leave empty to update notes only)' : 'Upload Assignment File *' ?>
                        </label>
                        <input type="file" name="submission_file" class="form-control" accept=".pdf,.doc,.docx,.zip,.rar,.txt,.sql,.jpg,.jpeg,.png,.webp" <?= $isSubmitted ? '' : 'required' ?>>
                        <small class="text-muted">Formats: PDF, Word (DOC/DOCX), SQL, TXT, Images (JPG/PNG), ZIP/RAR. Max 25MB.</small>
                      </div>

                      <div class="mb-0">
                        <label class="form-label fw-semibold small text-secondary">Student Notes / Remarks (Optional)</label>
                        <textarea name="student_comment" class="form-control" rows="2" placeholder="Optional comments for your lecturer..."><?= e($a['student_comment'] ?? '') ?></textarea>
                      </div>
                    </div>

                    <div class="modal-footer bg-light py-2 px-4">
                      <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3" data-bs-dismiss="modal">Cancel</button>
                      <button type="submit" class="btn btn-danger btn-sm px-4 rounded-pill fw-bold" style="background:#7A1418;border-color:#7A1418;">
                        <?= $isSubmitted ? 'Save Changes' : 'Confirm &amp; Upload' ?>
                      </button>
                    </div>
                  </form>
                </div>
              </div>
            <?php endif; ?>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>

    </div>
  </main>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
