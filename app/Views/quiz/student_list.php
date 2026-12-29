<?php
/**
 * Student Online MCQ & CBT Quizzes Portal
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

      <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
          <h4 class="fw-bold mb-1 text-dark"><i class="bi bi-ui-checks-grid text-danger me-2"></i>Online Quizzes &amp; CBT Exams</h4>
          <p class="text-muted small mb-0">Practice quizzes, TVEC CBT mock exams, and graded tests assigned to your batch.</p>
        </div>

        <form method="GET" action="index.php" class="d-flex flex-wrap gap-2">
          <input type="hidden" name="page" value="student_quizzes">
          <select name="subject_id" class="form-select form-select-sm" style="width:auto;" onchange="this.form.submit()">
            <option value="">All Subjects</option>
            <?php foreach ($subjects as $s): ?>
              <option value="<?= (int)$s['id'] ?>" <?= (string)($filters['subject_id'] ?? '') === (string)$s['id'] ? 'selected' : '' ?>><?= e($s['subject_code']) ?></option>
            <?php endforeach; ?>
          </select>
          <select name="type" class="form-select form-select-sm" style="width:auto;" onchange="this.form.submit()">
            <option value="">All Types</option>
            <option value="practice" <?= ($filters['type'] ?? '') === 'practice' ? 'selected' : '' ?>>Practice</option>
            <option value="cbt_mock" <?= ($filters['type'] ?? '') === 'cbt_mock' ? 'selected' : '' ?>>CBT Mock</option>
            <option value="graded_exam" <?= ($filters['type'] ?? '') === 'graded_exam' ? 'selected' : '' ?>>Graded Test</option>
          </select>
        </form>
      </div>

      <?php if (empty($quizzes)): ?>
        <div class="card border-0 shadow-sm rounded-4 bg-white p-5 text-center text-muted">
          <i class="bi bi-journal-check fs-1 mb-2 opacity-50"></i>
          <h5 class="fw-bold text-dark">No Quizzes Published Yet</h5>
          <p class="small mb-0">Your lecturers haven't published any quizzes for your batch yet. Check back soon!</p>
        </div>
      <?php else: ?>
        <div class="row g-4">
          <?php foreach ($quizzes as $q):
            $tb = $typeBadges[$q['quiz_type']] ?? $typeBadges['practice'];
            $isTimed = ((int)$q['is_timed'] === 1 && (int)$q['time_limit_minutes'] > 0);
            $maxAtt = (int)$q['max_attempts'];
            $state = $q['availability_state'];
          ?>
            <div class="col-12 col-lg-6">
              <div class="gf-card p-4 h-100 d-flex flex-column justify-content-between">
                <div>
                  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                    <div class="d-flex flex-wrap gap-1">
                      <span class="badge border rounded-pill <?= $tb['cls'] ?>"><?= e($tb['label']) ?></span>
                      <?php if ($isTimed): ?>
                        <span class="badge bg-dark text-white rounded-pill"><i class="bi bi-stopwatch me-1"></i><?= (int)$q['time_limit_minutes'] ?> min</span>
                      <?php else: ?>
                        <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill"><i class="bi bi-infinity me-1"></i>No Time Limit</span>
                      <?php endif; ?>
                      <?php if ($q['requires_pin']): ?>
                        <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle rounded-pill"><i class="bi bi-key-fill me-1"></i>PIN Required</span>
                      <?php endif; ?>
                    </div>
                    <?php if ($q['best_percentage'] !== null): ?>
                      <span class="badge <?= (float)$q['best_percentage'] >= (float)$q['pass_percentage'] ? 'bg-success' : 'bg-danger' ?> rounded-pill px-2.5">
                        Best: <?= e($q['best_percentage']) ?>%
                      </span>
                    <?php endif; ?>
                  </div>

                  <h5 class="fw-bold text-dark mb-1"><?= e($q['title']) ?></h5>
                  <div class="small text-muted mb-2">
                    <i class="bi bi-book me-1"></i><?= e($q['subject_code'] ? ($q['subject_code'] . ' — ' . $q['subject_name']) : 'General') ?>
                    &bull; <i class="bi bi-person ms-1 me-1"></i><?= e($q['creator_name']) ?>
                  </div>
                  <?php if (!empty($q['description'])): ?>
                    <p class="small text-secondary mb-3"><?= nl2br(e($q['description'])) ?></p>
                  <?php endif; ?>

                  <div class="row g-2 small text-muted mb-3">
                    <div class="col-6"><i class="bi bi-list-ol me-1 text-primary"></i><strong><?= (int)$q['question_count'] ?></strong> Questions (<?= rtrim(rtrim(number_format((float)$q['total_marks'], 2), '0'), '.') ?> marks)</div>
                    <div class="col-6"><i class="bi bi-award me-1 text-success"></i>Pass Mark: <strong><?= e($q['pass_percentage']) ?>%</strong></div>
                    <div class="col-6"><i class="bi bi-arrow-repeat me-1"></i>Attempts: <strong><?= (int)$q['attempts_used'] ?> / <?= $maxAtt === 0 ? '∞' : $maxAtt ?></strong></div>
                    <?php if (!empty($q['available_until'])): ?>
                      <div class="col-6"><i class="bi bi-calendar-event me-1 text-danger"></i>Closes: <strong><?= e(date('M j, g:i A', strtotime((string)$q['available_until']))) ?></strong></div>
                    <?php endif; ?>
                  </div>
                </div>

                <div class="pt-3 border-top d-flex flex-wrap gap-2">
                  <?php if ($state === 'in_progress'): ?>
                    <a href="index.php?page=quiz_take&amp;attempt=<?= (int)$q['active_attempt_id'] ?>" class="btn btn-warning fw-bold rounded-pill flex-grow-1">
                      <i class="bi bi-play-circle-fill me-1"></i> Resume Quiz
                    </a>
                  <?php elseif ($state === 'open'): ?>
                    <?php if ($q['requires_pin']): ?>
                      <button type="button" class="btn btn-danger fw-bold rounded-pill flex-grow-1" style="background:#7A1418;border-color:#7A1418;" data-bs-toggle="modal" data-bs-target="#pinModal<?= (int)$q['id'] ?>">
                        <i class="bi bi-key-fill me-1"></i> Enter PIN &amp; Start
                      </button>
                    <?php else: ?>
                      <form action="index.php?page=quiz_start" method="POST" class="flex-grow-1">
                        <?= Csrf::field() ?>
                        <input type="hidden" name="quiz_id" value="<?= (int)$q['id'] ?>">
                        <button type="submit" class="btn btn-danger w-100 fw-bold rounded-pill" style="background:#7A1418;border-color:#7A1418;">
                          <i class="bi bi-play-fill me-1"></i> <?= (int)$q['attempts_used'] > 0 ? 'Retake Quiz' : 'Start Quiz' ?>
                        </button>
                      </form>
                    <?php endif; ?>
                  <?php elseif ($state === 'upcoming'): ?>
                    <button type="button" class="btn btn-outline-secondary rounded-pill flex-grow-1" disabled>
                      <i class="bi bi-clock me-1"></i> Opens <?= e(date('M j, g:i A', strtotime((string)$q['available_from']))) ?>
                    </button>
                  <?php else: ?>
                    <button type="button" class="btn btn-outline-secondary rounded-pill flex-grow-1" disabled>
                      <i class="bi bi-lock-fill me-1"></i> <?= $state === 'maxed' ? 'Max Attempts Reached' : 'Quiz Closed' ?>
                    </button>
                  <?php endif; ?>

                  <?php if ($q['last_attempt_id'] !== null): ?>
                    <a href="index.php?page=quiz_result&amp;attempt=<?= (int)$q['last_attempt_id'] ?>" class="btn btn-outline-primary rounded-pill px-3 fw-semibold">
                      <i class="bi bi-clipboard-check me-1"></i> Result
                    </a>
                  <?php endif; ?>
                </div>
              </div>
            </div>

            <?php if ($q['requires_pin'] && $state === 'open'): ?>
              <div class="modal fade" id="pinModal<?= (int)$q['id'] ?>" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered modal-sm">
                  <div class="modal-content rounded-4 border-0 shadow">
                    <div class="modal-header text-white py-2.5" style="background:#7A1418;">
                      <h6 class="modal-title fw-bold"><i class="bi bi-key-fill me-1 text-warning"></i>Enter Exam PIN</h6>
                      <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <form action="index.php?page=quiz_start" method="POST">
                      <?= Csrf::field() ?>
                      <input type="hidden" name="quiz_id" value="<?= (int)$q['id'] ?>">
                      <div class="modal-body p-3">
                        <p class="small text-muted mb-2">Enter the access code provided by your lecturer to begin <strong><?= e($q['title']) ?></strong>.</p>
                        <input type="text" name="access_code" class="form-control text-center fw-bold" placeholder="PIN CODE" required autofocus>
                      </div>
                      <div class="modal-footer bg-light py-2">
                        <button type="submit" class="btn btn-danger w-100 rounded-pill fw-bold" style="background:#7A1418;border-color:#7A1418;">Start Quiz</button>
                      </div>
                    </form>
                  </div>
                </div>
              </div>
            <?php endif; ?>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </main>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
