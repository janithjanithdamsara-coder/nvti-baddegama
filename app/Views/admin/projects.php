<?php
/**
 * Admin & Teacher (Sir) Final Projects Tracker & Dynamic Track Manager View
 * Shows uploaded + not-uploaded students across all tracks, supports download, inline preview, review, CSV export, and Admin track CRUD.
 * NVTI Baddegama National Diploma Portal
 */

require_once __DIR__ . '/../layouts/header.php';
require_once __DIR__ . '/../layouts/navbar.php';

$currentRole = Auth::role();
$isAdmin = ($currentRole === 'admin');
$baseProjectsPage = $isAdmin ? 'admin_projects' : 'teacher_projects';
$reviewActionPage = $isAdmin ? 'admin_review_project' : 'teacher_review_project';
$exportActionPage = $isAdmin ? 'admin_export_projects' : 'teacher_export_projects';

$exportQuery = http_build_query([
    'page'         => $exportActionPage,
    'batch_status' => $batchStatusFilter,
    'class_id'     => $classFilter ?? '',
    'status'       => $statusFilter,
    'search'       => $search,
    'track_id'     => $trackFilterId,
    'track_state'  => $trackState,
]);
?>

<div class="app-wrapper">
  <?php require_once __DIR__ . '/../layouts/sidebar.php'; ?>

  <main class="main-content">
    <div class="container-fluid">
      <?= Flash::render() ?>

      <!-- Header Banner -->
      <div class="card border-0 shadow-sm rounded-4 mb-4 bg-white overflow-hidden">
        <div class="card-body p-4">
          <div class="d-flex flex-column flex-lg-row justify-content-between align-items-start align-items-lg-center gap-3">
            <div>
              <div class="d-flex align-items-center gap-2 mb-1">
                <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2.5 py-1 fw-semibold" style="color: #7A1418 !important;">
                  <i class="bi bi-layers-fill me-1"></i> <?= $isAdmin ? 'Admin Projects Hub' : 'Instructor (Sir) Projects Hub' ?>
                </span>
                <span class="badge bg-secondary-subtle text-secondary border px-2.5 py-1">
                  NVQ Level 5 Final Projects
                </span>
              </div>
              <h3 class="fw-bold text-dark mb-1">Final Projects Tracker &amp; Submissions</h3>
              <p class="text-muted small mb-0">
                Inspect student project archives (ZIP/RAR), documentation (PDF/Word), Drive/GitHub links, and track missing submissions by batch.
              </p>
            </div>

            <div class="d-flex align-items-center gap-2 flex-wrap">
              <a href="index.php?<?= e($exportQuery) ?>" class="btn btn-outline-success btn-sm rounded-pill px-3 fw-bold">
                <i class="bi bi-file-earmark-spreadsheet-fill me-1"></i> Export CSV Report
              </a>
              <?php if ($isAdmin): ?>
                <button type="button" class="btn btn-danger btn-sm rounded-pill px-3.5 fw-bold shadow-xs" id="openTrackManagerBtn" style="background: #7A1418; border-color: #7A1418;">
                  <i class="bi bi-sliders me-1"></i> Manage Project Tracks (<?= count($allTracks) ?>)
                </button>
              <?php endif; ?>
            </div>
          </div>
        </div>
      </div>

      <!-- KPI Metrics Row -->
      <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
          <div class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100">
            <div class="d-flex align-items-center justify-content-between mb-2">
              <span class="text-muted small fw-semibold">Total Students</span>
              <div class="rounded-3 p-2 bg-light text-primary"><i class="bi bi-people-fill fs-5"></i></div>
            </div>
            <h3 class="fw-bold text-dark mb-0"><?= (int)$metrics['total_students'] ?></h3>
            <small class="text-muted">In selected scope</small>
          </div>
        </div>

        <div class="col-6 col-md-3">
          <div class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100" style="border-left: 4px solid #10b981 !important;">
            <div class="d-flex align-items-center justify-content-between mb-2">
              <span class="text-muted small fw-semibold">All Tracks Submitted</span>
              <div class="rounded-3 p-2 bg-success-subtle text-success"><i class="bi bi-check-circle-fill fs-5"></i></div>
            </div>
            <h3 class="fw-bold text-success mb-0"><?= (int)$metrics['fully_completed'] ?></h3>
            <small class="text-muted"><?= (int)$metrics['total_tracks'] ?>/<?= (int)$metrics['total_tracks'] ?> tracks submitted</small>
          </div>
        </div>

        <div class="col-6 col-md-3">
          <div class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100" style="border-left: 4px solid #f59e0b !important;">
            <div class="d-flex align-items-center justify-content-between mb-2">
              <span class="text-muted small fw-semibold">Partial Uploads</span>
              <div class="rounded-3 p-2 bg-warning-subtle text-warning"><i class="bi bi-hourglass-split fs-5"></i></div>
            </div>
            <h3 class="fw-bold text-warning mb-0"><?= (int)$metrics['partial_uploaded'] ?></h3>
            <small class="text-muted">Some tracks missing</small>
          </div>
        </div>

        <div class="col-6 col-md-3">
          <div class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100" style="border-left: 4px solid #ef4444 !important;">
            <div class="d-flex align-items-center justify-content-between mb-2">
              <span class="text-muted small fw-semibold">Not Uploaded (0)</span>
              <div class="rounded-3 p-2 bg-danger-subtle text-danger"><i class="bi bi-exclamation-circle-fill fs-5"></i></div>
            </div>
            <h3 class="fw-bold text-danger mb-0"><?= (int)$metrics['not_uploaded_nothing'] ?></h3>
            <small class="text-muted">Zero projects uploaded</small>
          </div>
        </div>
      </div>

      <!-- Cohort Switcher Tabs -->
      <div class="d-flex align-items-center justify-content-between mb-2 flex-wrap gap-2">
        <div class="btn-group p-1 bg-white border rounded-pill shadow-xs" role="group">
          <a href="index.php?page=<?= e($baseProjectsPage) ?>&batch_status=active" class="btn btn-sm rounded-pill px-3 fw-bold <?= ($batchStatusFilter === 'active') ? 'btn-danger shadow-xs' : 'btn-light text-secondary' ?>" style="<?= ($batchStatusFilter === 'active') ? 'background: #7A1418; border-color: #7A1418;' : '' ?>">
            <i class="bi bi-broadcast me-1"></i> Active Cohorts
          </a>
          <a href="index.php?page=<?= e($baseProjectsPage) ?>&batch_status=archived" class="btn btn-sm rounded-pill px-3 fw-bold <?= ($batchStatusFilter === 'archived') ? 'btn-dark shadow-xs' : 'btn-light text-secondary' ?>">
            <i class="bi bi-archive-fill me-1"></i> Old Batches
          </a>
          <a href="index.php?page=<?= e($baseProjectsPage) ?>&batch_status=all" class="btn btn-sm rounded-pill px-3 fw-bold <?= ($batchStatusFilter === 'all') ? 'btn-secondary text-white' : 'btn-light text-secondary' ?>">
            <i class="bi bi-collection me-1"></i> All Records
          </a>
        </div>

        <span class="text-muted small fw-semibold">
          Showing <strong><?= count($students) ?></strong> student<?= count($students) === 1 ? '' : 's' ?>
        </span>
      </div>

      <!-- Filter & Search Card -->
      <div class="card border rounded-4 shadow-sm bg-white mb-4">
        <div class="card-body p-3">
          <form action="index.php" method="GET" class="row g-2 align-items-end">
            <input type="hidden" name="page" value="<?= e($baseProjectsPage) ?>">
            <input type="hidden" name="batch_status" value="<?= e($batchStatusFilter) ?>">

            <div class="col-12 col-md-3">
              <label class="form-label small fw-semibold text-muted mb-1">Search Student</label>
              <input type="text" class="form-control form-control-sm" name="search" value="<?= e($search) ?>" placeholder="Name, MIS No, Code...">
            </div>

            <div class="col-6 col-md-2">
              <label class="form-label small fw-semibold text-muted mb-1">Batch</label>
              <select class="form-select form-select-sm" name="class_id">
                <option value="">All Batches</option>
                <?php foreach ($classes as $cls): ?>
                  <option value="<?= (int)$cls['id'] ?>" <?= ($classFilter === (int)$cls['id']) ? 'selected' : '' ?>>
                    <?= e($cls['class_name']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="col-6 col-md-2">
              <label class="form-label small fw-semibold text-muted mb-1">Overall Status</label>
              <select class="form-select form-select-sm" name="status">
                <option value="all" <?= $statusFilter === 'all' ? 'selected' : '' ?>>All Students</option>
                <option value="completed" <?= $statusFilter === 'completed' ? 'selected' : '' ?>>Fully Completed</option>
                <option value="incomplete" <?= $statusFilter === 'incomplete' ? 'selected' : '' ?>>Incomplete / Missing</option>
                <option value="none" <?= $statusFilter === 'none' ? 'selected' : '' ?>>Not Uploaded (0)</option>
                <option value="needs_revision" <?= $statusFilter === 'needs_revision' ? 'selected' : '' ?>>Needs Revision</option>
              </select>
            </div>

            <div class="col-6 col-md-2">
              <label class="form-label small fw-semibold text-muted mb-1">Specific Track</label>
              <select class="form-select form-select-sm" name="track_id">
                <option value="0">All Tracks</option>
                <?php foreach ($tracks as $t): ?>
                  <option value="<?= (int)$t['id'] ?>" <?= ($trackFilterId === (int)$t['id']) ? 'selected' : '' ?>>
                    <?= e($t['title']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="col-6 col-md-2">
              <label class="form-label small fw-semibold text-muted mb-1">Track Upload State</label>
              <select class="form-select form-select-sm" name="track_state">
                <option value="all" <?= $trackState === 'all' ? 'selected' : '' ?>>Any State</option>
                <option value="uploaded" <?= $trackState === 'uploaded' ? 'selected' : '' ?>>Uploaded</option>
                <option value="missing" <?= $trackState === 'missing' ? 'selected' : '' ?>>Missing / Not Uploaded</option>
                <option value="both" <?= $trackState === 'both' ? 'selected' : '' ?>>Both ZIP &amp; DOC</option>
              </select>
            </div>

            <div class="col-12 col-md-1 d-grid">
              <button type="submit" class="btn btn-dark btn-sm fw-bold">Filter</button>
            </div>
          </form>
        </div>
      </div>

      <!-- Matrix Table -->
      <div class="card border-0 shadow-sm rounded-4 bg-white overflow-hidden">
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th class="ps-4 py-3" style="min-width: 220px;">Student</th>
                <th class="py-3 text-center" style="min-width: 110px;">Progress</th>
                <?php foreach ($tracks as $track): ?>
                  <th class="py-3 text-center" style="min-width: 175px;">
                    <i class="bi <?= e($track['icon'] ?: 'bi-folder2-open') ?> me-1" style="color: <?= e($track['accent_color'] ?: '#7A1418') ?>;"></i>
                    <?= e($track['title']) ?>
                  </th>
                <?php endforeach; ?>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($students)): ?>
                <tr>
                  <td colspan="<?= 2 + count($tracks) ?>" class="text-center py-5 text-muted">
                    <i class="bi bi-search fs-2 d-block mb-2"></i>
                    No students match the selected filters.
                  </td>
                </tr>
              <?php else: ?>
                <?php foreach ($students as $st): ?>
                  <tr>
                    <td class="ps-4 py-3">
                      <div class="d-flex align-items-center gap-2.5">
                        <?php if (!empty($st['profile_image'])): ?>
                          <img src="<?= e($st['profile_image']) ?>" alt="" class="rounded-circle object-fit-cover border flex-shrink-0" style="width: 38px; height: 38px;">
                        <?php else: ?>
                          <div class="rounded-circle text-white d-flex align-items-center justify-content-center fw-bold flex-shrink-0" style="width: 38px; height: 38px; font-size: 0.85rem; background: #7A1418;">
                            <?= strtoupper(substr((string)$st['name'], 0, 1)) ?>
                          </div>
                        <?php endif; ?>
                        <div class="min-w-0">
                          <div class="fw-bold text-dark text-truncate"><?= e($st['name']) ?></div>
                          <div class="text-muted small font-monospace">
                            <?= !empty($st['mis_number']) ? 'MIS: ' . e($st['mis_number']) : e($st['student_code'] ?: 'No Code') ?>
                          </div>
                          <?php if (!empty($st['class_name'])): ?>
                            <span class="badge bg-light text-secondary border" style="font-size: 0.68rem;"><?= e($st['class_name']) ?></span>
                          <?php endif; ?>
                        </div>
                      </div>
                    </td>

                    <td class="text-center">
                      <?php if ($st['overall_state'] === 'completed'): ?>
                        <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2.5 py-1 fw-bold">
                          <?= (int)$st['submitted_count'] ?>/<?= (int)$st['total_tracks'] ?> Done
                        </span>
                      <?php elseif ($st['overall_state'] === 'partial'): ?>
                        <span class="badge bg-warning-subtle text-warning border border-warning-subtle rounded-pill px-2.5 py-1 fw-bold">
                          <?= (int)$st['submitted_count'] ?>/<?= (int)$st['total_tracks'] ?> Partial
                        </span>
                      <?php else: ?>
                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-2.5 py-1 fw-bold">
                          0/<?= (int)$st['total_tracks'] ?> None
                        </span>
                      <?php endif; ?>
                    </td>

                    <?php foreach ($tracks as $track):
                      $tid = (int)$track['id'];
                      $proj = $st['projects'][$tid] ?? null;
                      $hasZip = $proj && !empty($proj['zip_filename']);
                      $hasDoc = $proj && !empty($proj['doc_filename']);
                      $hasLink = $proj && !empty($proj['external_link']);
                      $hasAny = ($hasZip || $hasDoc || $hasLink);
                    ?>
                      <td class="text-center">
                        <?php if (!$hasAny): ?>
                          <span class="badge bg-light text-danger border border-danger-subtle rounded-pill px-2.5 py-1 fw-semibold" style="font-size: 0.74rem;">
                            <i class="bi bi-x-circle me-1"></i> Not Uploaded
                          </span>
                        <?php else:
                          $reviewPayload = [
                            'project_id'        => (int)$proj['id'],
                            'student_name'      => $st['name'],
                            'student_mis'       => $st['mis_number'] ?: $st['student_code'],
                            'track_title'       => $track['title'],
                            'project_title'     => $proj['project_title'] ?? '',
                            'notes'             => $proj['notes'] ?? '',
                            'has_zip'           => $hasZip,
                            'zip_original_name' => $proj['zip_original_name'] ?? '',
                            'zip_size_text'     => $hasZip ? ProjectManager::formatBytes((int)$proj['zip_size']) : '',
                            'has_doc'           => $hasDoc,
                            'doc_original_name' => $proj['doc_original_name'] ?? '',
                            'doc_size_text'     => $hasDoc ? ProjectManager::formatBytes((int)$proj['doc_size']) : '',
                            'external_link'     => $proj['external_link'] ?? '',
                            'status'            => $proj['status'],
                            'reviewer_comment'  => $proj['reviewer_comment'] ?? '',
                            'updated_at'        => $proj['updated_at'] ?? '',
                          ];
                          $stStatus = $proj['status'];
                        ?>
                          <div class="d-flex flex-column align-items-center gap-1">
                            <div class="d-flex align-items-center gap-1 flex-wrap justify-content-center">
                              <span class="badge <?= $hasZip ? 'bg-warning-subtle text-dark border border-warning-subtle' : 'bg-light text-muted border' ?>" style="font-size: 0.7rem;">
                                ZIP <?= $hasZip ? '✓' : '✗' ?>
                              </span>
                              <span class="badge <?= $hasDoc ? 'bg-info-subtle text-dark border border-info-subtle' : 'bg-light text-muted border' ?>" style="font-size: 0.7rem;">
                                DOC <?= $hasDoc ? '✓' : '✗' ?>
                              </span>
                              <?php if ($hasLink): ?>
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle" style="font-size: 0.7rem;">Link ✓</span>
                              <?php endif; ?>
                            </div>

                            <button type="button"
                                    class="btn btn-sm rounded-pill px-2.5 py-0.5 fw-bold open-review-project-btn <?= $stStatus === 'approved' ? 'btn-outline-success' : ($stStatus === 'needs_revision' ? 'btn-outline-danger' : 'btn-outline-primary') ?>"
                                    style="font-size: 0.73rem;"
                                    data-review="<?= e(json_encode($reviewPayload)) ?>">
                              <i class="bi bi-eye-fill me-1"></i>
                              <?= $stStatus === 'approved' ? 'Approved' : ($stStatus === 'needs_revision' ? 'Revision' : 'Inspect') ?>
                            </button>
                          </div>
                        <?php endif; ?>
                      </td>
                    <?php endforeach; ?>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>

        <div class="card-footer bg-white p-3 text-muted small border-top d-flex justify-content-between align-items-center flex-wrap gap-2">
          <span><i class="bi bi-shield-check text-primary me-1"></i> NVTI Baddegama NVQ Level 5 Final Project Submission Tracker</span>
          <span>Click <strong>Inspect</strong> on any submission to download ZIP, preview documentation, or write feedback.</span>
        </div>
      </div>

    </div>
  </main>
</div>

<!-- ================= INSPECT & REVIEW PROJECT MODAL ================= -->
<div class="modal fade" id="reviewProjectModal" tabindex="-1" aria-labelledby="reviewProjTitle" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-fullscreen-sm-down modal-dialog-centered modal-dialog-scrollable" style="max-width: 980px;">
    <div class="modal-content border-0 rounded-4 shadow overflow-hidden">
      <div class="modal-header border-bottom py-2.5 px-3 px-md-4 bg-light">
        <div class="min-w-0">
          <h6 class="modal-title fw-bold text-dark mb-0 text-truncate" id="reviewProjTitle">Inspect Student Project</h6>
          <small class="text-muted d-block text-truncate" id="reviewProjSub"></small>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>

      <div class="modal-body p-3 p-md-4">
        <!-- Project Info + File Action Buttons -->
        <div class="row g-3 mb-3 align-items-center">
          <div class="col-12 col-lg-6">
            <div class="p-3 rounded-3 bg-light border h-100">
              <div class="fw-bold text-dark mb-1" id="reviewProjName">—</div>
              <div class="small text-secondary" id="reviewProjNotes" style="white-space: pre-line;">No description provided.</div>
            </div>
          </div>

          <div class="col-12 col-lg-6">
            <div class="d-flex flex-wrap gap-2 justify-content-lg-end">
              <a href="#" id="reviewDownloadZipBtn" class="btn btn-warning btn-sm rounded-pill px-3 fw-bold d-none">
                <i class="bi bi-file-earmark-zip-fill me-1"></i> <span id="reviewZipLabel">Download ZIP</span>
              </a>
              <a href="#" id="reviewViewDocTabBtn" target="_blank" class="btn btn-outline-primary btn-sm rounded-pill px-3 fw-bold d-none">
                <i class="bi bi-box-arrow-up-right me-1"></i> Open Doc Full View
              </a>
              <a href="#" id="reviewDownloadDocBtn" class="btn btn-outline-dark btn-sm rounded-pill px-3 fw-bold d-none">
                <i class="bi bi-download me-1"></i> Download Doc
              </a>
              <a href="#" id="reviewExternalLinkBtn" target="_blank" rel="noopener noreferrer" class="btn btn-primary btn-sm rounded-pill px-3 fw-bold d-none">
                <i class="bi bi-link-45deg me-1"></i> Open Drive / GitHub
              </a>
            </div>
          </div>
        </div>

        <!-- Inline Document Preview -->
        <div id="reviewDocPreviewWrap" class="rounded-3 border overflow-hidden d-none" style="height: clamp(260px, 48vh, 460px); background: #525659;">
          <iframe id="reviewDocFrame" src="" style="width: 100%; height: 100%; border: none; display: block;"></iframe>
        </div>
        <div id="reviewNoDocNotice" class="alert alert-light border text-center small text-muted py-4 mb-0 d-none">
          <i class="bi bi-file-earmark-zip fs-3 d-block mb-1 text-warning"></i>
          No PDF/Word document uploaded for this project yet. Use the ZIP download or Drive/GitHub link button above to inspect the project.
        </div>
      </div>

      <div class="modal-footer bg-light border-top p-3">
        <form action="index.php?page=<?= e($reviewActionPage) ?>" method="POST" class="d-flex flex-column flex-md-row align-items-stretch align-items-md-center gap-2 w-100 m-0">
          <?= Csrf::field() ?>
          <input type="hidden" name="project_id" id="reviewFormProjectId" value="">
          <input type="hidden" name="return_url" value="<?= e($_SERVER['REQUEST_URI'] ?? 'index.php?page=' . $baseProjectsPage) ?>">

          <div class="input-group input-group-sm flex-grow-1">
            <span class="input-group-text bg-white"><i class="bi bi-chat-left-dots"></i></span>
            <input type="text" class="form-control" name="reviewer_comment" id="reviewFormComment" placeholder="Feedback or revision notes for the student...">
          </div>

          <div class="d-flex align-items-center justify-content-end gap-2 flex-shrink-0">
            <button type="submit" name="status" value="needs_revision" class="btn btn-outline-danger btn-sm rounded-pill px-3 fw-bold">
              <i class="bi bi-arrow-repeat me-1"></i> Needs Revision
            </button>
            <button type="submit" name="status" value="approved" class="btn btn-success btn-sm rounded-pill px-4 fw-bold shadow-sm">
              <i class="bi bi-check-circle-fill me-1"></i> Approve
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<?php if ($isAdmin): ?>
<!-- ================= ADMIN MANAGE PROJECT TRACKS MODAL ================= -->
<div class="modal fade" id="manageTracksModal" tabindex="-1" aria-labelledby="manageTracksModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
    <div class="modal-content border-0 rounded-4 shadow">
      <div class="modal-header border-bottom py-3 px-4 bg-light">
        <div>
          <h5 class="modal-title fw-bold text-dark mb-0" id="manageTracksModalLabel">Manage Final Project Tracks</h5>
          <small class="text-muted">Add new project categories or edit existing tracks dynamically</small>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>

      <div class="modal-body p-4">
        <!-- Existing Tracks List -->
        <h6 class="fw-bold text-dark mb-2">Existing Tracks</h6>
        <div class="list-group mb-4">
          <?php foreach ($allTracks as $tr): ?>
            <div class="list-group-item d-flex justify-content-between align-items-center gap-2 flex-wrap">
              <div class="d-flex align-items-center gap-2.5 min-w-0">
                <div class="rounded-3 p-2 d-flex align-items-center justify-content-center" style="width: 38px; height: 38px; background: <?= e($tr['accent_color']) ?>18; color: <?= e($tr['accent_color']) ?>;">
                  <i class="bi <?= e($tr['icon']) ?>"></i>
                </div>
                <div class="min-w-0">
                  <div class="fw-bold text-dark small">
                    <?= e($tr['title']) ?>
                    <?php if ((int)$tr['is_active'] !== 1): ?>
                      <span class="badge bg-secondary-subtle text-secondary ms-1">Hidden</span>
                    <?php endif; ?>
                  </div>
                  <div class="text-muted" style="font-size: 0.74rem;">
                    Order: <?= (int)$tr['sort_order'] ?> &bull; Key: <code><?= e($tr['track_key']) ?></code>
                  </div>
                </div>
              </div>

              <div class="d-flex align-items-center gap-1.5">
                <button type="button"
                        class="btn btn-sm btn-outline-primary rounded-pill px-2.5 edit-track-btn"
                        data-track="<?= e(json_encode($tr)) ?>">
                  <i class="bi bi-pencil-fill me-1"></i> Edit
                </button>
                <form action="index.php?page=admin_toggle_project_track" method="POST" class="d-inline m-0">
                  <?= Csrf::field() ?>
                  <input type="hidden" name="track_id" value="<?= (int)$tr['id'] ?>">
                  <input type="hidden" name="return_url" value="<?= e($_SERVER['REQUEST_URI'] ?? 'index.php?page=admin_projects') ?>">
                  <button type="submit" class="btn btn-sm <?= (int)$tr['is_active'] === 1 ? 'btn-outline-secondary' : 'btn-outline-success' ?> rounded-pill px-2.5">
                    <?= (int)$tr['is_active'] === 1 ? 'Hide' : 'Activate' ?>
                  </button>
                </form>
              </div>
            </div>
          <?php endforeach; ?>
        </div>

        <!-- Add / Edit Track Form -->
        <div class="p-3 rounded-3 bg-light border">
          <div class="d-flex justify-content-between align-items-center mb-2">
            <h6 class="fw-bold text-dark mb-0" id="trackFormHeading">Add New Project Track</h6>
            <button type="button" class="btn btn-link btn-sm text-decoration-none d-none" id="resetTrackFormBtn">Clear / Add New</button>
          </div>
          <form action="index.php?page=admin_save_project_track" method="POST" id="saveTrackForm">
            <?= Csrf::field() ?>
            <input type="hidden" name="track_id" id="trackFormId" value="">
            <input type="hidden" name="return_url" value="<?= e($_SERVER['REQUEST_URI'] ?? 'index.php?page=admin_projects') ?>">

            <div class="row g-2">
              <div class="col-12 col-md-6">
                <label class="form-label small fw-semibold mb-1">Track Title (English) *</label>
                <input type="text" class="form-control form-control-sm" name="title" id="trackFormTitle" required maxlength="150" placeholder="e.g., IoT / Robotics Project">
              </div>
              <div class="col-12 col-md-6">
                <label class="form-label small fw-semibold mb-1">Sinhala Subtitle (Optional)</label>
                <input type="text" class="form-control form-control-sm" name="title_si" id="trackFormTitleSi" maxlength="150" placeholder="e.g., IoT ව්‍යාපෘතිය">
              </div>
              <div class="col-12">
                <label class="form-label small fw-semibold mb-1">Short Description</label>
                <input type="text" class="form-control form-control-sm" name="description" id="trackFormDesc" maxlength="255" placeholder="Brief description shown to students">
              </div>
              <div class="col-6 col-md-5">
                <label class="form-label small fw-semibold mb-1">Icon</label>
                <select class="form-select form-select-sm" name="icon" id="trackFormIcon">
                  <?php foreach (ProjectManager::getAvailableIcons() as $iconClass => $iconLabel): ?>
                    <option value="<?= e($iconClass) ?>"><?= e($iconLabel) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-3 col-md-3">
                <label class="form-label small fw-semibold mb-1">Accent Color</label>
                <input type="color" class="form-control form-control-sm form-control-color w-100" name="accent_color" id="trackFormColor" value="#7A1418">
              </div>
              <div class="col-3 col-md-4">
                <label class="form-label small fw-semibold mb-1">Display Order</label>
                <input type="number" class="form-control form-control-sm" name="sort_order" id="trackFormOrder" value="<?= count($allTracks) + 1 ?>" min="1">
              </div>
            </div>

            <div class="mt-3 text-end">
              <button type="submit" class="btn btn-danger btn-sm rounded-pill px-4 fw-bold" style="background: #7A1418; border-color: #7A1418;">
                <i class="bi bi-save-fill me-1"></i> Save Track
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>
<?php endif; ?>

<script>
document.addEventListener('DOMContentLoaded', function () {
  const reviewModalEl = document.getElementById('reviewProjectModal');
  const reviewModal = new bootstrap.Modal(reviewModalEl);

  const zipBtn = document.getElementById('reviewDownloadZipBtn');
  const zipLabel = document.getElementById('reviewZipLabel');
  const viewDocBtn = document.getElementById('reviewViewDocTabBtn');
  const dlDocBtn = document.getElementById('reviewDownloadDocBtn');
  const extLinkBtn = document.getElementById('reviewExternalLinkBtn');
  const previewWrap = document.getElementById('reviewDocPreviewWrap');
  const previewFrame = document.getElementById('reviewDocFrame');
  const noDocNotice = document.getElementById('reviewNoDocNotice');

  document.querySelectorAll('.open-review-project-btn').forEach(function (btn) {
    btn.addEventListener('click', function () {
      const d = JSON.parse(this.getAttribute('data-review'));
      document.getElementById('reviewProjTitle').textContent = d.track_title + ' \u2022 ' + d.student_name;
      document.getElementById('reviewProjSub').textContent = (d.student_mis || 'No MIS') + (d.updated_at ? ' \u2022 Updated: ' + d.updated_at : '');
      document.getElementById('reviewProjName').textContent = d.project_title || '(Untitled Project)';
      document.getElementById('reviewProjNotes').textContent = d.notes || 'No description provided.';

      document.getElementById('reviewFormProjectId').value = d.project_id;
      document.getElementById('reviewFormComment').value = d.reviewer_comment || '';

      if (d.has_zip) {
        zipBtn.href = 'index.php?page=download_project_file&id=' + d.project_id + '&type=zip';
        zipLabel.textContent = 'Download ZIP (' + d.zip_size_text + ')';
        zipBtn.classList.remove('d-none');
      } else {
        zipBtn.classList.add('d-none');
      }

      if (d.has_doc) {
        const docViewUrl = 'index.php?page=view_project_doc&id=' + d.project_id;
        viewDocBtn.href = docViewUrl;
        dlDocBtn.href = 'index.php?page=download_project_file&id=' + d.project_id + '&type=doc';
        viewDocBtn.classList.remove('d-none');
        dlDocBtn.classList.remove('d-none');
        previewFrame.src = docViewUrl;
        previewWrap.classList.remove('d-none');
        noDocNotice.classList.add('d-none');
      } else {
        viewDocBtn.classList.add('d-none');
        dlDocBtn.classList.add('d-none');
        previewFrame.src = '';
        previewWrap.classList.add('d-none');
        noDocNotice.classList.remove('d-none');
      }

      if (d.external_link) {
        extLinkBtn.href = d.external_link;
        extLinkBtn.classList.remove('d-none');
      } else {
        extLinkBtn.classList.add('d-none');
      }

      reviewModal.show();
    });
  });

  reviewModalEl.addEventListener('hidden.bs.modal', function () {
    previewFrame.src = '';
  });

  // Admin Track Manager wiring
  const openTrackMgrBtn = document.getElementById('openTrackManagerBtn');
  const manageTracksEl = document.getElementById('manageTracksModal');
  if (openTrackMgrBtn && manageTracksEl) {
    const tracksModal = new bootstrap.Modal(manageTracksEl);
    openTrackMgrBtn.addEventListener('click', function () {
      tracksModal.show();
    });

    const resetBtn = document.getElementById('resetTrackFormBtn');
    function resetTrackForm() {
      document.getElementById('trackFormHeading').textContent = 'Add New Project Track';
      document.getElementById('trackFormId').value = '';
      document.getElementById('trackFormTitle').value = '';
      document.getElementById('trackFormTitleSi').value = '';
      document.getElementById('trackFormDesc').value = '';
      document.getElementById('trackFormIcon').value = 'bi-folder2-open';
      document.getElementById('trackFormColor').value = '#7A1418';
      document.getElementById('trackFormOrder').value = '<?= count($allTracks) + 1 ?>';
      resetBtn.classList.add('d-none');
    }

    resetBtn.addEventListener('click', resetTrackForm);

    document.querySelectorAll('.edit-track-btn').forEach(function (btn) {
      btn.addEventListener('click', function () {
        const tr = JSON.parse(this.getAttribute('data-track'));
        document.getElementById('trackFormHeading').textContent = 'Edit Track: ' + tr.title;
        document.getElementById('trackFormId').value = tr.id;
        document.getElementById('trackFormTitle').value = tr.title || '';
        document.getElementById('trackFormTitleSi').value = tr.title_si || '';
        document.getElementById('trackFormDesc').value = tr.description || '';
        document.getElementById('trackFormIcon').value = tr.icon || 'bi-folder2-open';
        document.getElementById('trackFormColor').value = tr.accent_color || '#7A1418';
        document.getElementById('trackFormOrder').value = tr.sort_order || 1;
        resetBtn.classList.remove('d-none');
      });
    });
  }
});
</script>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
