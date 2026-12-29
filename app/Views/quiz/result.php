<?php
/**
 * Quiz Attempt Result & Question-by-Question Review
 * Shared for Students (respecting show_results_mode) and Staff reviewing an attempt.
 * NVTI Baddegama National Diploma Portal
 */
require_once __DIR__ . '/../layouts/header.php';
require_once __DIR__ . '/../layouts/navbar.php';

$passed = ((int)$attempt['passed'] === 1);
$heroBg = $showScore
    ? ($passed ? 'linear-gradient(135deg, #065f46 0%, #16a34a 100%)' : 'linear-gradient(135deg, #7A1418 0%, #dc2626 100%)')
    : 'linear-gradient(135deg, #1e293b 0%, #334155 100%)';
?>

<div class="app-wrapper">
  <?php require_once __DIR__ . '/../layouts/sidebar.php'; ?>

  <main class="main-content">
    <div class="container-fluid">
      <?= Flash::render() ?>

      <!-- Result Hero Card -->
      <div class="card border-0 shadow-sm rounded-4 mb-4 overflow-hidden text-white" style="background: <?= $heroBg ?>;">
        <div class="card-body p-4 p-lg-5">
          <div class="d-flex flex-column flex-md-row align-items-center justify-content-between gap-4">
            <div class="text-center text-md-start">
              <div class="d-flex flex-wrap justify-content-center justify-content-md-start gap-2 mb-2">
                <?php if ($showScore): ?>
                  <span class="badge bg-white text-dark rounded-pill px-3 py-1 fw-bold">
                    <?= $passed ? '✓ PASSED' : '✗ NEEDS IMPROVEMENT' ?>
                  </span>
                <?php else: ?>
                  <span class="badge bg-warning text-dark rounded-pill px-3 py-1 fw-bold">
                    <i class="bi bi-clock-history me-1"></i> SUBMITTED — RESULTS PENDING
                  </span>
                <?php endif; ?>
                <span class="badge bg-dark bg-opacity-25 text-white rounded-pill px-3 py-1">Attempt #<?= (int)$attempt['attempt_number'] ?></span>
              </div>

              <h3 class="fw-bold mb-1"><?= e($quiz['title']) ?></h3>
              <?php if ($isStaff): ?>
                <div class="text-white-50 small mb-2">
                  Student: <strong class="text-white"><?= e($attempt['student_name']) ?></strong>
                  (<?= e($attempt['student_code'] ?: $attempt['student_email']) ?>)
                  &bull; Batch: <?= e($attempt['class_name'] ?: '—') ?>
                </div>
              <?php endif; ?>
              <div class="small text-white-50">
                Time Spent: <strong class="text-white"><?= e(QuizManager::formatDuration((int)$attempt['time_spent_seconds'])) ?></strong>
                &bull; Submitted: <strong class="text-white"><?= !empty($attempt['submitted_at']) ? e(date('M j, Y g:i A', strtotime((string)$attempt['submitted_at']))) : '—' ?></strong>
                <?php if ((int)$attempt['tab_switches'] > 0): ?>
                  &bull; Tab Switches: <strong class="text-warning"><?= (int)$attempt['tab_switches'] ?></strong>
                <?php endif; ?>
              </div>

              <div class="d-flex flex-wrap justify-content-center justify-content-md-start gap-2 mt-3">
                <?php if ($isStaff): ?>
                  <a href="index.php?page=quiz_responses&amp;id=<?= (int)$quiz['id'] ?>" class="btn btn-light btn-sm rounded-pill px-3 fw-bold">
                    <i class="bi bi-arrow-left me-1"></i> Back to Responses
                  </a>
                <?php else: ?>
                  <a href="index.php?page=student_quizzes" class="btn btn-light btn-sm rounded-pill px-3 fw-bold">
                    <i class="bi bi-arrow-left me-1"></i> All Quizzes
                  </a>
                  <?php if ($canRetake): ?>
                    <form action="index.php?page=quiz_start" method="POST" class="d-inline">
                      <?= Csrf::field() ?>
                      <input type="hidden" name="quiz_id" value="<?= (int)$quiz['id'] ?>">
                      <button type="submit" class="btn btn-outline-light btn-sm rounded-pill px-3 fw-bold">
                        <i class="bi bi-arrow-repeat me-1"></i> Retake Quiz
                      </button>
                    </form>
                  <?php endif; ?>
                <?php endif; ?>
              </div>
            </div>

            <?php if ($showScore): ?>
              <div class="quiz-score-ring flex-shrink-0">
                <div class="fs-2 fw-bold lh-1"><?= e(rtrim(rtrim(number_format((float)$attempt['percentage'], 1), '0'), '.')) ?>%</div>
                <div class="small text-white-50 mt-1"><?= e($attempt['obtained_marks']) ?> / <?= e($attempt['total_marks']) ?></div>
              </div>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <?php if (!$showScore): ?>
        <div class="card border-0 shadow-sm rounded-4 bg-white p-5 text-center">
          <i class="bi bi-hourglass-split fs-1 text-primary mb-2"></i>
          <h5 class="fw-bold text-dark">Your submission has been recorded!</h5>
          <p class="text-muted small mb-0">Scores and answer review will be released by your lecturer after the quiz closes.</p>
        </div>
      <?php elseif (!$showAnswers): ?>
        <div class="card border-0 shadow-sm rounded-4 bg-white p-4 text-center text-muted">
          <i class="bi bi-eye-slash fs-2 mb-2"></i>
          <div class="fw-semibold text-dark">Detailed answer review is hidden for this quiz.</div>
          <small>Your score above has been recorded.</small>
        </div>
      <?php else: ?>
        <h5 class="fw-bold text-dark mb-3"><i class="bi bi-card-checklist me-2 text-primary"></i>Question-by-Question Review</h5>
        <?php foreach ($questions as $idx => $q):
          $isCorr = !empty($q['is_correct']);
          $stuAns = $q['student_answers'] ?? [];
          $corrAns = $q['correct_answers'] ?? [];
        ?>
          <div class="gf-question-card <?= $isCorr ? 'review-correct' : 'review-wrong' ?>">
            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
              <div class="d-flex flex-wrap gap-2 align-items-center">
                <span class="badge bg-dark rounded-pill">Q<?= $idx + 1 ?></span>
                <?php if ($isCorr): ?>
                  <span class="badge bg-success rounded-pill"><i class="bi bi-check-lg me-1"></i>Correct</span>
                <?php else: ?>
                  <span class="badge bg-danger rounded-pill"><i class="bi bi-x-lg me-1"></i>Incorrect</span>
                <?php endif; ?>
              </div>
              <span class="small fw-bold <?= $isCorr ? 'text-success' : 'text-danger' ?>">
                <?= e($q['marks_awarded']) ?> / <?= e($q['marks']) ?> marks
              </span>
            </div>

            <div class="fw-semibold text-dark mb-2" style="white-space:pre-wrap;"><?= e($q['question_text']) ?></div>

            <?php if (!empty($q['code_snippet'])): ?>
              <div class="quiz-code-block">
                <div class="quiz-code-head"><?= strtoupper(e($q['code_lang'] ?: 'code')) ?></div>
                <pre><code><?= e($q['code_snippet']) ?></code></pre>
              </div>
            <?php endif; ?>

            <?php if (!empty($q['image_path'])): ?>
              <img src="index.php?page=quiz_image&amp;id=<?= (int)$q['id'] ?>" alt="Diagram" class="quiz-diagram-img" style="max-height:220px;">
            <?php endif; ?>

            <?php if ($q['question_type'] === 'short_answer'): ?>
              <div class="small mb-1"><strong>Your Answer:</strong> <?= !empty($stuAns[0]) ? e($stuAns[0]) : '<em class="text-muted">Not answered</em>' ?></div>
              <div class="small text-success fw-semibold"><strong>Accepted Answer(s):</strong> <?= e(implode(' | ', $corrAns)) ?></div>
            <?php else: ?>
              <div class="d-flex flex-column gap-1">
                <?php foreach ($q['options'] as $opt):
                  $oKey = (string)$opt['key'];
                  $isStu = in_array($oKey, $stuAns, true);
                  $isRight = in_array($oKey, $corrAns, true);
                  $cls = 'bg-white border-light-subtle';
                  if ($isRight) $cls = 'bg-success-subtle border-success text-success-emphasis fw-semibold';
                  elseif ($isStu && !$isRight) $cls = 'bg-danger-subtle border-danger text-danger-emphasis';
                ?>
                  <div class="px-3 py-1.5 rounded-3 border small d-flex justify-content-between align-items-center <?= $cls ?>">
                    <span><strong><?= e($oKey) ?>.</strong> <?= e($opt['text']) ?></span>
                    <span class="flex-shrink-0 ms-2">
                      <?php if ($isRight): ?><i class="bi bi-check-circle-fill text-success"></i> Correct<?php endif; ?>
                      <?php if ($isStu && !$isRight): ?><i class="bi bi-x-circle-fill text-danger"></i> Your Choice<?php elseif ($isStu && $isRight): ?> (Your Choice)<?php endif; ?>
                    </span>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>

            <?php if (!empty($q['explanation'])): ?>
              <div class="mt-2 p-2.5 rounded-3 bg-white border small text-dark">
                <i class="bi bi-lightbulb-fill text-warning me-1"></i><strong>Explanation:</strong> <?= e($q['explanation']) ?>
              </div>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </main>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
