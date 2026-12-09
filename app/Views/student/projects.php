<?php
/**
 * Student Final Projects Portal View
 * Allows uploading, editing, and replacing ZIP/RAR (up to 100MB), PDF/Word docs, and Drive/GitHub links anytime.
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

      <!-- Header Banner -->
      <div class="card border-0 shadow-sm rounded-4 mb-4 bg-white overflow-hidden">
        <div class="card-body p-4">
          <div class="d-flex flex-column flex-lg-row justify-content-between align-items-start align-items-lg-center gap-3">
            <div>
              <div class="d-flex align-items-center gap-2 mb-1 flex-wrap">
                <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2.5 py-1 fw-semibold" style="color: #7A1418 !important;">
                  <i class="bi bi-layers-fill me-1"></i> NVQ Level 5 Final Projects
                </span>
                <?php if (!empty($profile['class_name'])): ?>
                  <span class="badge bg-secondary-subtle text-secondary border px-2.5 py-1">
                    <?= e($profile['class_name']) ?>
                  </span>
                <?php endif; ?>
              </div>
              <h3 class="fw-bold text-dark mb-1">My Final Projects Portfolio</h3>
              <p class="text-muted small mb-0">
                අවසන් ව්‍යාපෘති (Graphic, Web, Desktop, Mobile) ගොනු උඩුගත කිරීම හා යාවත්කාලීන කිරීම &bull;
                Student: <strong><?= e(Auth::user()['name']) ?></strong>
                <?php if (!empty($profile['mis_number'])): ?>
                  <span class="font-monospace">(MIS: <?= e($profile['mis_number']) ?>)</span>
                <?php elseif (!empty($profile['student_code'])): ?>
                  <span class="font-monospace">(<?= e($profile['student_code']) ?>)</span>
                <?php endif; ?>
              </p>
            </div>

            <!-- Summary Pill Box -->
            <div class="bg-light p-3 rounded-4 border d-flex align-items-center gap-3 flex-wrap">
              <div class="text-center pe-3 border-end">
                <div class="fs-4 fw-bold text-primary mb-0"><?= (int)$summary['submitted_count'] ?>/<?= (int)$summary['total_tracks'] ?></div>
                <div class="text-muted text-uppercase" style="font-size: 0.68rem; font-weight: 600;">Submitted</div>
              </div>
              <div class="text-center pe-3 border-end">
                <div class="fs-4 fw-bold text-info mb-0"><?= (int)$summary['both_uploaded_count'] ?></div>
                <div class="text-muted text-uppercase" style="font-size: 0.68rem; font-weight: 600;">ZIP + Doc</div>
              </div>
              <div class="text-center pe-3 border-end">
                <div class="fs-4 fw-bold text-success mb-0"><?= (int)$summary['approved_count'] ?></div>
                <div class="text-muted text-uppercase" style="font-size: 0.68rem; font-weight: 600;">Approved</div>
              </div>
              <div class="text-center">
                <div class="fs-4 fw-bold <?= $summary['percent'] >= 100 ? 'text-success' : 'text-warning' ?> mb-0"><?= (int)$summary['percent'] ?>%</div>
                <div class="text-muted text-uppercase" style="font-size: 0.68rem; font-weight: 600;">Progress</div>
              </div>
            </div>
          </div>

          <!-- Overall Progress Bar -->
          <div class="mt-4 pt-2 border-top">
            <div class="d-flex justify-content-between align-items-center mb-1.5 small">
              <span class="fw-semibold text-dark">Final Projects Submission Progress</span>
              <span class="fw-bold <?= $summary['missing_count'] === 0 ? 'text-success' : 'text-primary' ?>">
                <?= (int)$summary['submitted_count'] ?> of <?= (int)$summary['total_tracks'] ?> Project Tracks Submitted
              </span>
            </div>
            <div class="progress" style="height: 10px; border-radius: 999px;">
              <div class="progress-bar <?= $summary['missing_count'] === 0 ? 'bg-success' : 'bg-primary' ?>"
                   role="progressbar"
                   style="width: <?= (int)$summary['percent'] ?>%; transition: width 0.5s ease;"
                   aria-valuenow="<?= (int)$summary['percent'] ?>"
                   aria-valuemin="0"
                   aria-valuemax="100">
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Guidelines Alert -->
      <div class="alert border-0 shadow-sm rounded-4 p-3 mb-4 text-dark d-flex align-items-center justify-content-between gap-3 flex-wrap" style="background: linear-gradient(90deg, #eff6ff 0%, #f0fdf4 100%); border-left: 5px solid #2563eb !important;">
        <div class="d-flex align-items-center gap-3">
          <div class="rounded-circle p-2 d-flex align-items-center justify-content-center text-primary bg-white shadow-sm flex-shrink-0" style="width: 44px; height: 44px;">
            <i class="bi bi-cloud-arrow-up-fill fs-4 text-primary"></i>
          </div>
          <div>
            <h6 class="fw-bold mb-0.5 text-dark">Upload &amp; Edit Instructions / උපදෙස්</h6>
            <p class="small text-secondary mb-0">
              එක් එක් Project Track එක සඳහා <strong>Project Archive (<code>.zip</code> / <code>.rar</code> — max 100MB)</strong> සහ <strong>Documentation (<code>.pdf</code> / <code>.doc</code> / <code>.docx</code> — max 25MB)</strong> upload කරන්න.
              විශාල projects සඳහා අමතරව <strong>Google Drive / GitHub Link</strong> එකක්ද දැමිය හැක. ඔබ upload කළ ඕනෑම file එකක් පසුව <strong>ඕනෑම වෙලාවක Edit / Replace</strong> කළ හැක.
            </p>
          </div>
        </div>
        <div class="d-flex align-items-center gap-2">
          <?php if ($summary['missing_count'] === 0 && $summary['total_tracks'] > 0): ?>
            <span class="badge bg-success text-white py-2 px-3 rounded-pill fw-semibold shadow-sm">
              <i class="bi bi-check-circle-fill me-1"></i> All Tracks Submitted
            </span>
          <?php else: ?>
            <span class="badge bg-warning text-dark py-2 px-3 rounded-pill fw-semibold shadow-sm">
              <i class="bi bi-exclamation-triangle-fill me-1"></i> <?= (int)$summary['missing_count'] ?> Track<?= $summary['missing_count'] === 1 ? '' : 's' ?> Pending
            </span>
          <?php endif; ?>
        </div>
      </div>

      <!-- Project Track Cards Grid -->
      <?php if (empty($tracks)): ?>
        <div class="card border-0 shadow-sm rounded-4 p-5 text-center bg-white">
          <i class="bi bi-folder-x fs-1 text-muted mb-2"></i>
          <h5 class="fw-bold text-dark">No Active Project Tracks</h5>
          <p class="text-muted small mb-0">The administrator has not enabled any project tracks yet. Please check back later.</p>
        </div>
      <?php else: ?>
        <div class="row g-4 mb-4">
          <?php foreach ($tracks as $track):
            $tid = (int)$track['id'];
            $proj = $projects[$tid] ?? null;
            $hasZip = $proj && !empty($proj['zip_filename']);
            $hasDoc = $proj && !empty($proj['doc_filename']);
            $hasLink = $proj && !empty($proj['external_link']);
            $isSubmitted = ($hasZip || $hasDoc || $hasLink);
            $status = $proj['status'] ?? 'missing';
            $accent = $track['accent_color'] ?: '#7A1418';

            $cardPayload = [
              'track_id'          => $tid,
              'track_title'       => $track['title'],
              'track_title_si'    => $track['title_si'] ?? '',
              'project_title'     => $proj['project_title'] ?? '',
              'notes'             => $proj['notes'] ?? '',
              'external_link'     => $proj['external_link'] ?? '',
              'zip_original_name' => $proj['zip_original_name'] ?? '',
              'zip_size_text'     => $hasZip ? ProjectManager::formatBytes((int)$proj['zip_size']) : '',
              'doc_original_name' => $proj['doc_original_name'] ?? '',
              'doc_size_text'     => $hasDoc ? ProjectManager::formatBytes((int)$proj['doc_size']) : '',
            ];
          ?>
            <div class="col-12 col-lg-6">
              <div class="card h-100 border rounded-4 shadow-sm bg-white overflow-hidden d-flex flex-column" style="border-top: 4px solid <?= e($accent) ?> !important;">
                <div class="card-body p-4 d-flex flex-column flex-grow-1 min-w-0">
                  <!-- Card Header -->
                  <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
                    <div class="d-flex align-items-center gap-3 min-w-0">
                      <div class="rounded-3 p-2.5 d-flex align-items-center justify-content-center flex-shrink-0" style="width: 50px; height: 50px; background: <?= e($accent) ?>15; color: <?= e($accent) ?>;">
                        <i class="bi <?= e($track['icon'] ?: 'bi-folder2-open') ?> fs-4"></i>
                      </div>
                      <div class="min-w-0">
                        <h5 class="fw-bold text-dark mb-0 text-truncate"><?= e($track['title']) ?></h5>
                        <?php if (!empty($track['title_si'])): ?>
                          <div class="small text-muted text-truncate"><?= e($track['title_si']) ?></div>
                        <?php endif; ?>
                      </div>
                    </div>

                    <div class="flex-shrink-0">
                      <?php if (!$isSubmitted): ?>
                        <span class="badge bg-secondary-subtle text-secondary border rounded-pill px-2.5 py-1 fw-semibold">
                          <i class="bi bi-dash-circle me-1"></i> Not Uploaded
                        </span>
                      <?php elseif ($status === 'approved'): ?>
                        <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2.5 py-1 fw-bold">
                          <i class="bi bi-patch-check-fill me-1"></i> Approved
                        </span>
                      <?php elseif ($status === 'needs_revision'): ?>
                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-2.5 py-1 fw-bold">
                          <i class="bi bi-exclamation-triangle-fill me-1"></i> Needs Revision
                        </span>
                      <?php else: ?>
                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-2.5 py-1 fw-bold">
                          <i class="bi bi-check-circle-fill me-1"></i> Submitted
                        </span>
                      <?php endif; ?>
                    </div>
                  </div>

                  <?php if (!empty($track['description'])): ?>
                    <p class="text-muted small mb-3"><?= e($track['description']) ?></p>
                  <?php endif; ?>

                  <?php if ($isSubmitted): ?>
                    <!-- Project Title & Notes -->
                    <?php if (!empty($proj['project_title']) || !empty($proj['notes'])): ?>
                      <div class="bg-light rounded-3 p-3 mb-3 border">
                        <?php if (!empty($proj['project_title'])): ?>
                          <div class="fw-bold text-dark small mb-1">
                            <i class="bi bi-bookmark-star-fill text-warning me-1"></i> <?= e($proj['project_title']) ?>
                          </div>
                        <?php endif; ?>
                        <?php if (!empty($proj['notes'])): ?>
                          <div class="text-secondary small mb-0" style="white-space: pre-line;"><?= e($proj['notes']) ?></div>
                        <?php endif; ?>
                      </div>
                    <?php endif; ?>

                    <!-- Saved Artifacts List -->
                    <div class="d-flex flex-column gap-2 mb-3 min-w-0">
                      <!-- ZIP / RAR Status -->
                      <div class="d-flex align-items-center justify-content-between gap-2 p-2.5 rounded-3 border <?= $hasZip ? 'bg-white' : 'bg-light' ?> overflow-hidden">
                        <div class="d-flex align-items-center gap-2 flex-grow-1 min-w-0 overflow-hidden">
                          <i class="bi bi-file-earmark-zip-fill fs-5 flex-shrink-0 <?= $hasZip ? 'text-warning' : 'text-muted' ?>"></i>
                          <div class="flex-grow-1 min-w-0 overflow-hidden">
                            <div class="small fw-bold text-dark">Project Archive (ZIP/RAR)</div>
                            <?php if ($hasZip): ?>
                              <div class="text-muted text-truncate" style="font-size: 0.76rem;" title="<?= e($proj['zip_original_name']) ?>">
                                <?= e($proj['zip_original_name']) ?> &bull; <strong><?= e(ProjectManager::formatBytes((int)$proj['zip_size'])) ?></strong>
                              </div>
                            <?php else: ?>
                              <div class="text-muted" style="font-size: 0.76rem;">Not uploaded yet</div>
                            <?php endif; ?>
                          </div>
                        </div>
                        <?php if ($hasZip): ?>
                          <a href="index.php?page=download_project_file&id=<?= (int)$proj['id'] ?>&type=zip" class="btn btn-sm btn-outline-dark rounded-pill px-2.5 flex-shrink-0">
                            <i class="bi bi-download me-1"></i> ZIP
                          </a>
                        <?php endif; ?>
                      </div>

                      <!-- Document Status -->
                      <div class="d-flex align-items-center justify-content-between gap-2 p-2.5 rounded-3 border <?= $hasDoc ? 'bg-white' : 'bg-light' ?> overflow-hidden">
                        <div class="d-flex align-items-center gap-2 flex-grow-1 min-w-0 overflow-hidden">
                          <i class="bi bi-file-earmark-richtext-fill fs-5 flex-shrink-0 <?= $hasDoc ? 'text-danger' : 'text-muted' ?>"></i>
                          <div class="flex-grow-1 min-w-0 overflow-hidden">
                            <div class="small fw-bold text-dark">Project Documentation (PDF/Word)</div>
                            <?php if ($hasDoc): ?>
                              <div class="text-muted text-truncate" style="font-size: 0.76rem;" title="<?= e($proj['doc_original_name']) ?>">
                                <?= e($proj['doc_original_name']) ?> &bull; <strong><?= e(ProjectManager::formatBytes((int)$proj['doc_size'])) ?></strong>
                              </div>
                            <?php else: ?>
                              <div class="text-muted" style="font-size: 0.76rem;">Not uploaded yet</div>
                            <?php endif; ?>
                          </div>
                        </div>
                        <?php if ($hasDoc): ?>
                          <div class="d-flex align-items-center gap-1 flex-shrink-0">
                            <a href="index.php?page=view_project_doc&id=<?= (int)$proj['id'] ?>" target="_blank" class="btn btn-sm btn-outline-primary rounded-pill px-2.5" title="View Document">
                              <i class="bi bi-eye-fill me-1"></i> View
                            </a>
                            <a href="index.php?page=download_project_file&id=<?= (int)$proj['id'] ?>&type=doc" class="btn btn-sm btn-outline-secondary rounded-pill px-2" title="Download Document">
                              <i class="bi bi-download"></i>
                            </a>
                          </div>
                        <?php endif; ?>
                      </div>

                      <!-- External Drive / GitHub Link -->
                      <?php if ($hasLink): ?>
                        <div class="d-flex align-items-center justify-content-between gap-2 p-2.5 rounded-3 border bg-white overflow-hidden">
                          <div class="d-flex align-items-center gap-2 flex-grow-1 min-w-0 overflow-hidden">
                            <i class="bi bi-link-45deg fs-5 text-primary flex-shrink-0"></i>
                            <div class="flex-grow-1 min-w-0 overflow-hidden">
                              <div class="small fw-bold text-dark">Drive / GitHub Link</div>
                              <div class="text-primary text-truncate" style="font-size: 0.76rem;" title="<?= e($proj['external_link']) ?>"><?= e($proj['external_link']) ?></div>
                            </div>
                          </div>
                          <a href="<?= e($proj['external_link']) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-primary rounded-pill px-2.5 flex-shrink-0">
                            <i class="bi bi-box-arrow-up-right me-1"></i> Open
                          </a>
                        </div>
                      <?php endif; ?>
                    </div>

                    <!-- Reviewer Comment (if any) -->
                    <?php if (!empty($proj['reviewer_comment'])): ?>
                      <div class="alert <?= $status === 'needs_revision' ? 'alert-danger' : 'alert-info' ?> rounded-3 py-2 px-3 small mb-3">
                        <div class="fw-bold mb-0.5">
                          <i class="bi bi-chat-square-quote-fill me-1"></i>
                          Feedback <?= !empty($proj['reviewer_name']) ? 'by ' . e($proj['reviewer_name']) : '' ?>:
                        </div>
                        <div><?= e($proj['reviewer_comment']) ?></div>
                      </div>
                    <?php endif; ?>
                  <?php else: ?>
                    <div class="rounded-3 border border-dashed bg-light p-4 text-center my-auto mb-3">
                      <i class="bi bi-cloud-upload fs-3 text-muted d-block mb-1"></i>
                      <div class="small fw-semibold text-dark">No files uploaded for this track yet</div>
                      <div class="text-muted" style="font-size: 0.78rem;">Upload your Project ZIP/RAR (up to 100MB), PDF/Word report, or Drive/GitHub link.</div>
                    </div>
                  <?php endif; ?>

                  <!-- Card Footer Action -->
                  <div class="mt-auto pt-3 border-top d-flex justify-content-between align-items-center gap-2 flex-wrap">
                    <small class="text-muted">
                      <?php if ($proj && !empty($proj['updated_at'])): ?>
                        <i class="bi bi-clock-history me-1"></i> Updated: <?= date('M d, Y h:i A', strtotime($proj['updated_at'])) ?>
                      <?php else: ?>
                        <i class="bi bi-info-circle me-1"></i> Ready for submission
                      <?php endif; ?>
                    </small>

                    <button type="button"
                            class="btn <?= $isSubmitted ? 'btn-outline-danger' : 'btn-danger' ?> btn-sm rounded-pill px-3.5 fw-bold shadow-xs open-project-modal-btn"
                            style="<?= $isSubmitted ? 'border-color: #7A1418; color: #7A1418;' : 'background: #7A1418; border-color: #7A1418;' ?>"
                            data-project="<?= e(json_encode($cardPayload)) ?>">
                      <i class="bi <?= $isSubmitted ? 'bi-pencil-square' : 'bi-cloud-arrow-up-fill' ?> me-1"></i>
                      <?= $isSubmitted ? 'Edit / Replace Project' : 'Upload Project' ?>
                    </button>
                  </div>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

    </div>
  </main>
</div>

<!-- ================= UPLOAD / EDIT PROJECT MODAL ================= -->
<div class="modal fade" id="projectUploadModal" tabindex="-1" aria-labelledby="projectUploadModalTitle" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
    <form action="index.php?page=student_save_project" method="POST" enctype="multipart/form-data" id="studentProjectForm" class="modal-content border-0 rounded-4 shadow overflow-hidden">
      <?= Csrf::field() ?>
      <input type="hidden" name="track_id" id="modalTrackId" value="">

      <div class="modal-header border-bottom py-3 px-4 bg-light flex-shrink-0">
        <div class="d-flex align-items-center gap-2.5 min-w-0">
          <div class="rounded-circle p-2 bg-danger-subtle text-danger d-flex align-items-center justify-content-center flex-shrink-0" style="width: 40px; height: 40px; color: #7A1418 !important;">
            <i class="bi bi-layers-fill fs-5"></i>
          </div>
          <div class="min-w-0">
            <h5 class="modal-title fw-bold text-dark mb-0 text-truncate" id="projectUploadModalTitle">Upload Final Project</h5>
            <small class="text-muted d-block text-truncate" id="projectUploadModalSub"></small>
          </div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>

      <div class="modal-body p-4">
        <div class="mb-3">
          <label for="modalProjectTitle" class="form-label fw-semibold small text-dark">Project Title (ව්‍යාපෘතියේ නම)</label>
          <input type="text" class="form-control" name="project_title" id="modalProjectTitle" maxlength="200" placeholder="e.g., NVTI Inventory & Billing Web App">
        </div>

        <div class="mb-3">
          <label for="modalProjectNotes" class="form-label fw-semibold small text-dark">Short Description / Tools &amp; Technologies Used</label>
          <textarea class="form-control" name="notes" id="modalProjectNotes" rows="2" placeholder="e.g., Built with PHP, MySQL, Bootstrap 5 / Figma / Flutter..."></textarea>
        </div>

        <div class="row g-3 mb-3">
          <!-- ZIP Upload -->
          <div class="col-12 col-md-6">
            <div class="p-3 rounded-3 border bg-light h-100 d-flex flex-column">
              <label for="modalZipFile" class="form-label fw-bold small text-dark mb-1">
                <i class="bi bi-file-earmark-zip-fill text-warning me-1"></i> Project Source (<code>.zip</code> / <code>.rar</code>)
              </label>
              <div class="text-muted mb-2" style="font-size: 0.75rem;">Max: <strong>100 MB</strong>. Leave empty to keep existing.</div>
              <div class="mt-auto">
                <input type="file" class="form-control form-control-sm" name="zip_file" id="modalZipFile" accept=".zip,.rar">

                <div id="existingZipBox" class="mt-2 p-2 rounded-2 bg-white border small d-none overflow-hidden">
                  <div class="text-success fw-semibold text-truncate" id="existingZipName"></div>
                  <div class="form-check mt-1">
                    <input class="form-check-input" type="checkbox" name="remove_zip" value="1" id="modalRemoveZip">
                    <label class="form-check-label text-danger" for="modalRemoveZip" style="font-size: 0.76rem;">
                      Remove current ZIP file
                    </label>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Document Upload -->
          <div class="col-12 col-md-6">
            <div class="p-3 rounded-3 border bg-light h-100 d-flex flex-column">
              <label for="modalDocFile" class="form-label fw-bold small text-dark mb-1">
                <i class="bi bi-file-earmark-pdf-fill text-danger me-1"></i> Documentation (<code>.pdf</code> / <code>.doc</code> / <code>.docx</code>)
              </label>
              <div class="text-muted mb-2" style="font-size: 0.75rem;">Max: <strong>25 MB</strong>. Leave empty to keep existing.</div>
              <div class="mt-auto">
                <input type="file" class="form-control form-control-sm" name="doc_file" id="modalDocFile" accept=".pdf,.doc,.docx">

                <div id="existingDocBox" class="mt-2 p-2 rounded-2 bg-white border small d-none overflow-hidden">
                  <div class="text-success fw-semibold text-truncate" id="existingDocName"></div>
                  <div class="form-check mt-1">
                    <input class="form-check-input" type="checkbox" name="remove_doc" value="1" id="modalRemoveDoc">
                    <label class="form-check-label text-danger" for="modalRemoveDoc" style="font-size: 0.76rem;">
                      Remove current Document
                    </label>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>

        <div class="mb-1">
          <label for="modalExternalLink" class="form-label fw-semibold small text-dark">
            <i class="bi bi-link-45deg text-primary me-1"></i> Google Drive / GitHub Link (Optional)
          </label>
          <input type="url" class="form-control" name="external_link" id="modalExternalLink" maxlength="500" placeholder="https://drive.google.com/... or https://github.com/username/repo">
          <div class="form-text small">If your project ZIP exceeds 100MB, upload it to Google Drive or GitHub and paste the link here.</div>
        </div>

        <div id="clientSizeAlert" class="alert alert-danger py-2 px-3 small mt-3 mb-0 d-none"></div>
      </div>

      <div class="modal-footer bg-light border-top px-4 py-3 d-flex justify-content-between align-items-center flex-shrink-0">
        <button type="button" class="btn btn-light border rounded-pill px-3" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-danger rounded-pill px-4 fw-bold shadow-sm" id="projectSubmitBtn" style="background: #7A1418; border-color: #7A1418;">
          <i class="bi bi-check-circle-fill me-1"></i> Save Project
        </button>
      </div>
    </form>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
  const modalEl = document.getElementById('projectUploadModal');
  const modal = new bootstrap.Modal(modalEl);

  const trackIdInput = document.getElementById('modalTrackId');
  const titleInput = document.getElementById('modalProjectTitle');
  const notesInput = document.getElementById('modalProjectNotes');
  const linkInput = document.getElementById('modalExternalLink');
  const zipInput = document.getElementById('modalZipFile');
  const docInput = document.getElementById('modalDocFile');
  const removeZipChk = document.getElementById('modalRemoveZip');
  const removeDocChk = document.getElementById('modalRemoveDoc');
  const existingZipBox = document.getElementById('existingZipBox');
  const existingDocBox = document.getElementById('existingDocBox');
  const existingZipName = document.getElementById('existingZipName');
  const existingDocName = document.getElementById('existingDocName');
  const sizeAlert = document.getElementById('clientSizeAlert');
  const submitBtn = document.getElementById('projectSubmitBtn');
  const form = document.getElementById('studentProjectForm');

  document.querySelectorAll('.open-project-modal-btn').forEach(function (btn) {
    btn.addEventListener('click', function () {
      const data = JSON.parse(this.getAttribute('data-project'));
      trackIdInput.value = data.track_id;
      document.getElementById('projectUploadModalTitle').textContent = data.track_title;
      document.getElementById('projectUploadModalSub').textContent = data.track_title_si || 'Upload or update your project files anytime';

      titleInput.value = data.project_title || '';
      notesInput.value = data.notes || '';
      linkInput.value = data.external_link || '';
      zipInput.value = '';
      docInput.value = '';
      removeZipChk.checked = false;
      removeDocChk.checked = false;
      sizeAlert.classList.add('d-none');
      submitBtn.disabled = false;
      submitBtn.innerHTML = '<i class="bi bi-check-circle-fill me-1"></i> Save Project';

      if (data.zip_original_name) {
        existingZipBox.classList.remove('d-none');
        existingZipName.textContent = 'Current: ' + data.zip_original_name + ' (' + data.zip_size_text + ')';
      } else {
        existingZipBox.classList.add('d-none');
      }

      if (data.doc_original_name) {
        existingDocBox.classList.remove('d-none');
        existingDocName.textContent = 'Current: ' + data.doc_original_name + ' (' + data.doc_size_text + ')';
      } else {
        existingDocBox.classList.add('d-none');
      }

      modal.show();
    });
  });

  function validateFileSizes() {
    sizeAlert.classList.add('d-none');
    const maxZip = 100 * 1024 * 1024;
    const maxDoc = 25 * 1024 * 1024;
    if (zipInput.files[0] && zipInput.files[0].size > maxZip) {
      sizeAlert.textContent = 'Selected ZIP/RAR file exceeds the 100 MB limit. Please upload a smaller archive or use a Google Drive / GitHub link.';
      sizeAlert.classList.remove('d-none');
      return false;
    }
    if (docInput.files[0] && docInput.files[0].size > maxDoc) {
      sizeAlert.textContent = 'Selected PDF/Word document exceeds the 25 MB limit.';
      sizeAlert.classList.remove('d-none');
      return false;
    }
    return true;
  }

  zipInput.addEventListener('change', validateFileSizes);
  docInput.addEventListener('change', validateFileSizes);

  form.addEventListener('submit', function (e) {
    if (!validateFileSizes()) {
      e.preventDefault();
      return;
    }
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status"></span> Uploading &amp; Saving...';
  });
});
</script>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
