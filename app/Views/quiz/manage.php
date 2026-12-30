<?php
/**
 * Online MCQ & CBT Quiz Management Dashboard (Master / Admin / Teacher)
 * NVTI Baddegama National Diploma Portal
 */
require_once __DIR__ . '/../layouts/header.php';
require_once __DIR__ . '/../layouts/navbar.php';

$typeBadges = [
    'practice'    => ['label' => 'Practice Quiz', 'cls' => 'bg-info-subtle text-info-emphasis border-info-subtle'],
    'cbt_mock'    => ['label' => 'Model CBT Exam', 'cls' => 'bg-primary-subtle text-primary border-primary-subtle'],
    'graded_exam' => ['label' => 'Graded Test', 'cls' => 'bg-danger-subtle text-danger border-danger-subtle'],
];
?>

<div class="app-wrapper">
  <?php require_once __DIR__ . '/../layouts/sidebar.php'; ?>

  <main class="main-content">
    <div class="container-fluid">
      <?= Flash::render() ?>

      <!-- Hero Header -->
      <div class="card border-0 shadow-sm rounded-4 mb-4 overflow-hidden text-white" style="background: linear-gradient(135deg, #5c0f12 0%, #7A1418 55%, #1e293b 100%);">
        <div class="card-body p-4">
          <div class="d-flex flex-column flex-lg-row justify-content-between align-items-start align-items-lg-center gap-3">
            <div>
              <span class="badge bg-warning text-dark fw-bold rounded-pill px-3 py-1 mb-2">
                <i class="bi bi-ui-checks-grid me-1"></i> GOOGLE FORMS &amp; TVEC CBT ENGINE
              </span>
              <h3 class="fw-bold mb-1">Online MCQ &amp; CBT Quizzes</h3>
              <p class="mb-0 text-white-50 small">
                Create timed exams (with countdown &amp; auto-submit) or untimed self-paced quizzes, import questions via CSV / paste text, and analyze responses.
              </p>
            </div>
            <div class="d-flex flex-wrap gap-2">
              <a href="index.php?page=quiz_sample_csv" class="btn btn-outline-light btn-sm rounded-pill px-3 fw-semibold">
                <i class="bi bi-filetype-csv me-1"></i> Sample CSV
              </a>
              <button type="button" class="btn btn-warning btn-sm rounded-pill px-3 fw-bold text-dark" data-bs-toggle="modal" data-bs-target="#createQuizModal">
                <i class="bi bi-plus-circle-fill me-1"></i> Create New Quiz
              </button>
            </div>
          </div>
        </div>
      </div>

      <!-- Filters -->
      <div class="card border-0 shadow-sm rounded-4 bg-white mb-4">
        <div class="card-body p-3">
          <form method="GET" action="index.php" class="row g-2 align-items-end">
            <input type="hidden" name="page" value="quiz_manage">
            <div class="col-12 col-md-4">
              <label class="form-label small fw-semibold text-muted mb-1">Search</label>
              <input type="text" name="search" value="<?= e($filters['search'] ?? '') ?>" class="form-control form-control-sm" placeholder="Quiz title or description...">
            </div>
            <div class="col-6 col-md-3">
              <label class="form-label small fw-semibold text-muted mb-1">Subject</label>
              <select name="subject_id" class="form-select form-select-sm">
                <option value="">All Subjects</option>
                <?php foreach ($subjects as $s): ?>
                  <option value="<?= (int)$s['id'] ?>" <?= (string)($filters['subject_id'] ?? '') === (string)$s['id'] ? 'selected' : '' ?>>
                    <?= e($s['subject_code']) ?> — <?= e($s['subject_name']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-6 col-md-2">
              <label class="form-label small fw-semibold text-muted mb-1">Batch</label>
              <select name="class_id" class="form-select form-select-sm">
                <option value="">All</option>
                <option value="all_batches" <?= ($filters['class_id'] ?? '') === 'all_batches' ? 'selected' : '' ?>>All Batches Only</option>
                <?php foreach ($classes as $c): ?>
                  <option value="<?= (int)$c['id'] ?>" <?= (string)($filters['class_id'] ?? '') === (string)$c['id'] ? 'selected' : '' ?>>
                    <?= e($c['class_name']) ?> — <?= ($c['status'] ?? '') === 'active' ? 'Active' : 'Archived' ?> (<?= (int)($c['student_count'] ?? 0) ?>)
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-6 col-md-2">
              <label class="form-label small fw-semibold text-muted mb-1">Status</label>
              <select name="status" class="form-select form-select-sm">
                <option value="">All Status</option>
                <option value="draft" <?= ($filters['status'] ?? '') === 'draft' ? 'selected' : '' ?>>Draft</option>
                <option value="published" <?= ($filters['status'] ?? '') === 'published' ? 'selected' : '' ?>>Published</option>
                <option value="closed" <?= ($filters['status'] ?? '') === 'closed' ? 'selected' : '' ?>>Closed</option>
              </select>
            </div>
            <div class="col-6 col-md-1 d-grid">
              <button type="submit" class="btn btn-dark btn-sm fw-bold">Filter</button>
            </div>
          </form>
        </div>
      </div>

      <!-- Quiz List -->
      <?php if (empty($quizzes)): ?>
        <div class="card border-0 shadow-sm rounded-4 bg-white p-5 text-center">
          <i class="bi bi-ui-checks-grid text-muted mb-3" style="font-size:3rem;opacity:0.35;"></i>
          <h5 class="fw-bold text-dark">No Quizzes Created Yet</h5>
          <p class="text-muted small mb-3">Create your first Timed CBT Mock Exam or Untimed Practice Quiz in seconds.</p>
          <div>
            <button type="button" class="btn btn-danger rounded-pill px-4 fw-bold" style="background:#7A1418;border-color:#7A1418;" data-bs-toggle="modal" data-bs-target="#createQuizModal">
              <i class="bi bi-plus-lg me-1"></i> Create New Quiz
            </button>
          </div>
        </div>
      <?php else: ?>
        <div class="row g-3">
          <?php foreach ($quizzes as $q):
            $tb = $typeBadges[$q['quiz_type']] ?? $typeBadges['practice'];
            $isTimed = ((int)$q['is_timed'] === 1 && (int)$q['time_limit_minutes'] > 0);
            $statusBadge = match ($q['status']) {
                'published' => '<span class="badge bg-success rounded-pill px-2.5"><i class="bi bi-broadcast me-1"></i>Published</span>',
                'closed'    => '<span class="badge bg-secondary rounded-pill px-2.5"><i class="bi bi-lock-fill me-1"></i>Closed</span>',
                default     => '<span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle rounded-pill px-2.5">Draft</span>',
            };
          ?>
            <div class="col-12 col-lg-6">
              <div class="gf-card p-4 h-100 d-flex flex-column justify-content-between">
                <div>
                  <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                    <div class="d-flex flex-wrap gap-1 align-items-center">
                      <span class="badge border <?= $tb['cls'] ?> rounded-pill"><?= e($tb['label']) ?></span>
                      <?php if ($isTimed): ?>
                        <span class="badge bg-dark text-white rounded-pill"><i class="bi bi-stopwatch me-1"></i><?= (int)$q['time_limit_minutes'] ?> min</span>
                      <?php else: ?>
                        <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill"><i class="bi bi-infinity me-1"></i>No Time Limit</span>
                      <?php endif; ?>
                      <?php if (!empty($q['access_code'])): ?>
                        <span class="badge bg-light text-dark border rounded-pill" title="Exam PIN Required"><i class="bi bi-key-fill me-1 text-warning"></i>PIN: <?= e($q['access_code']) ?></span>
                      <?php endif; ?>
                    </div>
                    <?= $statusBadge ?>
                  </div>

                  <h5 class="fw-bold text-dark mb-1"><?= e($q['title']) ?></h5>
                  <div class="small text-muted mb-2">
                    <i class="bi bi-book me-1"></i><?= e($q['subject_code'] ? ($q['subject_code'] . ' — ' . $q['subject_name']) : 'General') ?>
                    &bull; <i class="bi bi-people ms-1 me-1"></i><?= e($q['class_name'] ?: 'All Active Batches') ?>
                  </div>
                  <?php if (!empty($q['description'])): ?>
                    <p class="small text-secondary mb-3 text-truncate"><?= e($q['description']) ?></p>
                  <?php endif; ?>

                  <div class="row g-2 text-center mb-3">
                    <div class="col-3">
                      <div class="p-2 rounded-3 bg-light border">
                        <div class="fw-bold text-dark"><?= (int)$q['question_count'] ?></div>
                        <small class="text-muted" style="font-size:0.68rem;">Questions</small>
                      </div>
                    </div>
                    <div class="col-3">
                      <div class="p-2 rounded-3 bg-light border">
                        <div class="fw-bold text-dark"><?= rtrim(rtrim(number_format((float)$q['total_marks'], 2), '0'), '.') ?></div>
                        <small class="text-muted" style="font-size:0.68rem;">Total Marks</small>
                      </div>
                    </div>
                    <div class="col-3">
                      <div class="p-2 rounded-3 bg-light border">
                        <div class="fw-bold text-primary"><?= (int)$q['attempt_count'] ?></div>
                        <small class="text-muted" style="font-size:0.68rem;">Responses</small>
                      </div>
                    </div>
                    <div class="col-3">
                      <div class="p-2 rounded-3 bg-light border">
                        <div class="fw-bold text-success"><?= $q['avg_percentage'] !== null ? (e($q['avg_percentage']) . '%') : '—' ?></div>
                        <small class="text-muted" style="font-size:0.68rem;">Avg Score</small>
                      </div>
                    </div>
                  </div>
                </div>

                <div class="pt-2 border-top d-flex flex-wrap gap-1 align-items-center justify-content-between">
                  <div class="d-flex flex-wrap gap-1">
                    <a href="index.php?page=quiz_builder&amp;id=<?= (int)$q['id'] ?>" class="btn btn-sm btn-danger rounded-pill px-3 fw-semibold" style="background:#7A1418;border-color:#7A1418;">
                      <i class="bi bi-pencil-square me-1"></i> Build Questions
                    </a>
                    <a href="index.php?page=quiz_responses&amp;id=<?= (int)$q['id'] ?>" class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-semibold">
                      <i class="bi bi-bar-chart-fill me-1"></i> Responses
                    </a>
                  </div>

                  <div class="d-flex flex-wrap gap-1">
                    <?php if ($q['status'] !== 'published'): ?>
                      <form action="index.php?page=quiz_toggle_status" method="POST" class="d-inline">
                        <?= Csrf::field() ?>
                        <input type="hidden" name="quiz_id" value="<?= (int)$q['id'] ?>">
                        <input type="hidden" name="status" value="published">
                        <button type="submit" class="btn btn-sm btn-outline-success rounded-pill px-2.5" title="Publish Quiz">
                          <i class="bi bi-broadcast"></i>
                        </button>
                      </form>
                    <?php else: ?>
                      <form action="index.php?page=quiz_toggle_status" method="POST" class="d-inline">
                        <?= Csrf::field() ?>
                        <input type="hidden" name="quiz_id" value="<?= (int)$q['id'] ?>">
                        <input type="hidden" name="status" value="closed">
                        <button type="submit" class="btn btn-sm btn-outline-secondary rounded-pill px-2.5" title="Close Quiz">
                          <i class="bi bi-lock-fill"></i>
                        </button>
                      </form>
                    <?php endif; ?>

                    <form action="index.php?page=quiz_duplicate" method="POST" class="d-inline">
                      <?= Csrf::field() ?>
                      <input type="hidden" name="quiz_id" value="<?= (int)$q['id'] ?>">
                      <button type="submit" class="btn btn-sm btn-outline-dark rounded-pill px-2.5" title="Duplicate Quiz">
                        <i class="bi bi-copy"></i>
                      </button>
                    </form>

                    <form action="index.php?page=quiz_delete" method="POST" class="d-inline" onsubmit="return confirm('Permanently delete this quiz, all questions, and all student responses?');">
                      <?= Csrf::field() ?>
                      <input type="hidden" name="quiz_id" value="<?= (int)$q['id'] ?>">
                      <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-2.5" title="Delete Quiz">
                        <i class="bi bi-trash3"></i>
                      </button>
                    </form>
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

<!-- Create New Quiz Modal (Prominent Timed vs Untimed Selector) -->
<div class="modal fade" id="createQuizModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
    <form action="index.php?page=quiz_save" method="POST" class="modal-content rounded-4 border-0 shadow">
      <?= Csrf::field() ?>
      <div class="modal-header text-white" style="background:#7A1418;">
        <h5 class="modal-title fw-bold"><i class="bi bi-plus-circle-fill me-2 text-warning"></i>Create New MCQ / CBT Quiz</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body p-4">
          <div class="row g-3">
            <div class="col-12">
              <label class="form-label small fw-bold">Quiz Title *</label>
              <input type="text" name="title" class="form-control" required maxlength="220" placeholder="e.g., ICT501 — Database Systems Model CBT Exam 01">
            </div>
            <div class="col-12">
              <label class="form-label small fw-bold">Description / Instructions</label>
              <textarea name="description" class="form-control form-control-sm" rows="2" placeholder="Optional instructions shown to students before starting..."></textarea>
            </div>

            <div class="col-12 col-md-4">
              <label class="form-label small fw-bold">Quiz Type</label>
              <select name="quiz_type" class="form-select form-select-sm">
                <option value="practice">Practice Quiz</option>
                <option value="cbt_mock">Model CBT Exam</option>
                <option value="graded_exam">Graded Test</option>
              </select>
            </div>
            <div class="col-12 col-md-4">
              <label class="form-label small fw-bold">Subject</label>
              <select name="subject_id" class="form-select form-select-sm">
                <option value="">General / All Subjects</option>
                <?php foreach ($subjects as $s): ?>
                  <option value="<?= (int)$s['id'] ?>"><?= e($s['subject_code']) ?> — <?= e($s['subject_name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-12 col-md-4">
              <label class="form-label small fw-bold">Target Batch</label>
              <select name="class_id" class="form-select form-select-sm">
                <option value="">All Active Batches</option>
                <?php foreach ($classes as $c): ?>
                  <option value="<?= (int)$c['id'] ?>"><?= e($c['class_name']) ?> — <?= ($c['status'] ?? '') === 'active' ? 'Active' : 'Archived' ?> (<?= (int)($c['student_count'] ?? 0) ?> students)</option>
                <?php endforeach; ?>
              </select>
            </div>

            <!-- PROMINENT TIMER MODE SELECTOR -->
            <div class="col-12">
              <label class="form-label small fw-bold d-block mb-2"><i class="bi bi-clock-history me-1 text-danger"></i>Timer Mode (Timed or Untimed) *</label>
              <div class="row g-2" data-timer-toggle-group data-timer-target="createQuizMinutesWrap">
                <div class="col-12 col-md-6">
                  <label class="quiz-mode-card">
                    <input type="radio" name="is_timed" value="0" checked class="form-check-input mt-1">
                    <div>
                      <div class="fw-bold text-dark small"><i class="bi bi-infinity text-success me-1"></i>No Time Limit (Untimed)</div>
                      <div class="text-muted" style="font-size:0.74rem;">Self-paced practice or homework. Students submit whenever ready.</div>
                    </div>
                  </label>
                </div>
                <div class="col-12 col-md-6">
                  <label class="quiz-mode-card">
                    <input type="radio" name="is_timed" value="1" class="form-check-input mt-1">
                    <div>
                      <div class="fw-bold text-dark small"><i class="bi bi-stopwatch-fill text-danger me-1"></i>Timed Exam (Countdown)</div>
                      <div class="text-muted" style="font-size:0.74rem;">Fixed timer with automatic submission when time runs out.</div>
                    </div>
                  </label>
                </div>
              </div>
              <div id="createQuizMinutesWrap" class="mt-2 p-3 rounded-3 bg-light border d-none">
                <label class="form-label small fw-bold mb-1">Time Limit (Minutes) *</label>
                <div class="d-flex align-items-center gap-2 flex-wrap">
                  <input type="number" name="time_limit_minutes" class="form-control form-control-sm" style="max-width:130px;" min="1" max="360" value="30">
                  <span class="small text-muted">minutes (1 – 360). Timer starts individually when each student begins.</span>
                </div>
              </div>
            </div>

            <div class="col-6 col-md-3">
              <label class="form-label small fw-bold">Pass Mark (%)</label>
              <input type="number" name="pass_percentage" class="form-control form-control-sm" min="1" max="100" value="50">
            </div>
            <div class="col-6 col-md-3">
              <label class="form-label small fw-bold">Max Attempts</label>
              <select name="max_attempts" class="form-select form-select-sm">
                <option value="1">1 Attempt</option>
                <option value="2">2 Attempts</option>
                <option value="3">3 Attempts</option>
                <option value="5">5 Attempts</option>
                <option value="0">Unlimited</option>
              </select>
            </div>
            <div class="col-12 col-md-3">
              <label class="form-label small fw-bold">Result Release</label>
              <select name="show_results_mode" class="form-select form-select-sm">
                <option value="immediate">Score + Answers Immediately</option>
                <option value="score_only">Score Only (Hide Answers)</option>
                <option value="after_close">After Quiz Closes</option>
              </select>
            </div>
            <div class="col-12 col-md-3">
              <label class="form-label small fw-bold">Exam PIN (Optional)</label>
              <input type="text" name="access_code" class="form-control form-control-sm" maxlength="40" placeholder="e.g., LAB2026">
            </div>

            <div class="col-6">
              <label class="form-label small fw-bold">Open From (Optional)</label>
              <input type="datetime-local" name="available_from" class="form-control form-control-sm">
            </div>
            <div class="col-6">
              <label class="form-label small fw-bold">Close At (Optional)</label>
              <input type="datetime-local" name="available_until" class="form-control form-control-sm">
            </div>

            <div class="col-12">
              <div class="d-flex flex-wrap gap-4 pt-2 border-top">
                <div class="form-check form-switch">
                  <input class="form-check-input" type="checkbox" name="shuffle_questions" id="chkShufQ" value="1">
                  <label class="form-check-label small fw-semibold" for="chkShufQ">Shuffle Questions</label>
                </div>
                <div class="form-check form-switch">
                  <input class="form-check-input" type="checkbox" name="shuffle_options" id="chkShufO" value="1">
                  <label class="form-check-label small fw-semibold" for="chkShufO">Shuffle Options</label>
                </div>
                <div class="form-check form-switch">
                  <input class="form-check-input" type="checkbox" name="track_tab_switches" id="chkTabTrack" value="1" checked>
                  <label class="form-check-label small fw-semibold" for="chkTabTrack">Track Tab Switches (Anti-Cheat)</label>
                </div>
              </div>
            </div>
          </div>
        </div>
        <div class="modal-footer bg-light">
          <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-danger btn-sm rounded-pill px-4 fw-bold" style="background:#7A1418;border-color:#7A1418;">
            Create Quiz &amp; Add Questions <i class="bi bi-arrow-right ms-1"></i>
          </button>
        </div>
    </form>
  </div>
</div>

<script src="assets/js/quiz.js?v=<?= file_exists(__DIR__ . '/../../../assets/js/quiz.js') ? filemtime(__DIR__ . '/../../../assets/js/quiz.js') : time() ?>"></script>
<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
