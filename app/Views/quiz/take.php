<?php
/**
 * Student Google Forms / CBT Exam Runner
 * STRICT SECURITY: Correct answers & explanations are NEVER rendered here!
 * NVTI Baddegama National Diploma Portal
 */
require_once __DIR__ . '/../layouts/header.php';
require_once __DIR__ . '/../layouts/navbar.php';

$isTimed = ((int)$quiz['is_timed'] === 1 && $remainingSeconds !== null);
$totalQ = count($questions);
$trackTabs = ((int)$quiz['track_tab_switches'] === 1);
$initialTabs = (int)($attempt['tab_switches'] ?? 0);
?>

<div class="app-wrapper">
  <?php require_once __DIR__ . '/../layouts/sidebar.php'; ?>

  <main class="main-content">
    <div class="container-fluid"
         id="nvtiQuizRunner"
         data-attempt-id="<?= (int)$attempt['id'] ?>"
         data-csrf="<?= e($csrfToken) ?>"
         data-track-tabs="<?= $trackTabs ? '1' : '0' ?>"
         data-is-timed="<?= $isTimed ? '1' : '0' ?>"
         data-remaining="<?= $isTimed ? (int)$remainingSeconds : '' ?>">

      <!-- Sticky CBT Top Bar -->
      <div class="quiz-runner-topbar d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div class="min-w-0">
          <div class="fw-bold text-dark text-truncate"><?= e($quiz['title']) ?></div>
          <div class="d-flex flex-wrap align-items-center gap-2">
            <span id="quizSaveStatus" class="small text-muted"><i class="bi bi-cloud-check me-1"></i>Auto-save active</span>
            <span id="quizTabWarningBadge" class="badge bg-warning text-dark rounded-pill <?= $initialTabs > 0 ? '' : 'd-none' ?>">
              <i class="bi bi-exclamation-triangle-fill me-1"></i>Tab switches: <span id="quizTabWarningCount"><?= $initialTabs ?></span>
            </span>
          </div>
        </div>

        <div class="d-flex align-items-center gap-2 flex-shrink-0">
          <?php if ($isTimed): ?>
            <div id="quizCountdownPill" class="quiz-timer-pill">
              <i class="bi bi-stopwatch-fill"></i>
              <span id="quizCountdownText">--:--</span>
            </div>
          <?php else: ?>
            <div class="quiz-timer-pill untimed">
              <i class="bi bi-infinity"></i>
              <span>No Time Limit</span>
            </div>
          <?php endif; ?>

          <button type="button" class="btn btn-danger rounded-pill px-3 fw-bold" style="background:#7A1418;border-color:#7A1418;" data-bs-toggle="modal" data-bs-target="#quizSubmitModal">
            <i class="bi bi-send-check-fill me-1"></i> Submit
          </button>
        </div>
      </div>

      <div class="row g-4">
        <!-- Questions Column -->
        <div class="col-12 col-lg-8 col-xl-9">
          <div class="gf-card p-3 px-4 mb-3">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 small text-muted">
              <span><strong><?= $totalQ ?></strong> Questions &bull; Total: <strong><?= rtrim(rtrim(number_format((float)$attempt['total_marks'], 2), '0'), '.') ?> marks</strong> &bull; Attempt #<?= (int)$attempt['attempt_number'] ?></span>
              <?php if ($trackTabs): ?>
                <span class="text-warning-emphasis"><i class="bi bi-shield-exclamation me-1"></i>Leaving this tab is recorded</span>
              <?php endif; ?>
            </div>
          </div>

          <?php foreach ($questions as $idx => $q):
            $qid = (int)$q['id'];
            $saved = $savedAnswers[$qid] ?? ['selected' => [], 'is_flagged' => false];
            $selArr = $saved['selected'];
            $isFlagged = (bool)$saved['is_flagged'];
            $qType = (string)$q['question_type'];
          ?>
            <div class="gf-question-card <?= $isFlagged ? 'is-flagged' : (!empty($selArr) ? 'is-answered' : '') ?>"
                 data-qid="<?= $qid ?>"
                 data-qtype="<?= e($qType) ?>"
                 data-flagged="<?= $isFlagged ? '1' : '0' ?>">

              <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                <div class="d-flex flex-wrap align-items-center gap-2">
                  <span class="badge bg-dark rounded-pill px-2.5">Question <?= $idx + 1 ?></span>
                  <?php if ($qType === 'multi_select'): ?>
                    <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle rounded-pill">Select ALL that apply</span>
                  <?php endif; ?>
                  <span class="small text-muted fw-semibold"><?= rtrim(rtrim(number_format((float)$q['marks'], 2), '0'), '.') ?> mark<?= (float)$q['marks'] == 1 ? '' : 's' ?></span>
                </div>

                <button type="button" class="btn btn-sm rounded-pill px-2.5 py-0.5 js-flag-btn <?= $isFlagged ? 'btn-warning' : 'btn-outline-secondary' ?>">
                  <i class="bi <?= $isFlagged ? 'bi-flag-fill' : 'bi-flag' ?> me-1"></i><?= $isFlagged ? 'Flagged' : 'Flag' ?>
                </button>
              </div>

              <div class="fw-semibold text-dark fs-6 mb-3" style="white-space:pre-wrap;"><?= e($q['question_text']) ?></div>

              <?php if (!empty($q['code_snippet'])): ?>
                <div class="quiz-code-block">
                  <div class="quiz-code-head"><?= strtoupper(e($q['code_lang'] ?: 'code')) ?></div>
                  <pre><code><?= e($q['code_snippet']) ?></code></pre>
                </div>
              <?php endif; ?>

              <?php if (!empty($q['image_path'])): ?>
                <img src="index.php?page=quiz_image&amp;id=<?= $qid ?>" alt="Question diagram" class="quiz-diagram-img" onclick="window.open(this.src, '_blank', 'noopener');">
              <?php endif; ?>

              <?php if ($qType === 'short_answer'): ?>
                <input type="text"
                       class="form-control js-short-answer"
                       value="<?= e($selArr[0] ?? '') ?>"
                       placeholder="Type your short answer here...">
              <?php else:
                $inputType = ($qType === 'multi_select') ? 'checkbox' : 'radio';
                foreach ($q['options'] as $opt):
                  $oKey = (string)$opt['key'];
                  $checked = in_array($oKey, $selArr, true);
              ?>
                  <label class="quiz-option-label">
                    <input type="<?= $inputType ?>"
                           name="q_<?= $qid ?><?= $inputType === 'checkbox' ? '[]' : '' ?>"
                           value="<?= e($oKey) ?>"
                           class="js-answer-input"
                           <?= $checked ? 'checked' : '' ?>>
                    <div>
                      <span class="fw-bold me-1"><?= e($oKey) ?>.</span>
                      <span><?= e($opt['text']) ?></span>
                    </div>
                  </label>
              <?php endforeach; endif; ?>
            </div>
          <?php endforeach; ?>

          <div class="text-center my-4">
            <button type="button" class="btn btn-danger btn-lg rounded-pill px-5 fw-bold shadow-sm" style="background:#7A1418;border-color:#7A1418;" data-bs-toggle="modal" data-bs-target="#quizSubmitModal">
              <i class="bi bi-check2-circle me-2"></i>Finish &amp; Submit Quiz
            </button>
          </div>
        </div>

        <!-- Right Sticky Question Navigator -->
        <div class="col-12 col-lg-4 col-xl-3">
          <div class="card border-0 shadow-sm rounded-4 bg-white p-3 quiz-nav-panel">
            <div class="d-flex justify-content-between align-items-center mb-2">
              <h6 class="fw-bold text-dark mb-0 small text-uppercase">Question Navigator</h6>
              <span class="small fw-bold text-success" id="quizAnsweredCount">0 / <?= $totalQ ?></span>
            </div>
            <div class="progress mb-3" style="height:8px;">
              <div id="quizProgressBar" class="progress-bar bg-success" style="width:0%;"></div>
            </div>

            <div class="quiz-nav-grid mb-3">
              <?php foreach ($questions as $idx => $q): ?>
                <button type="button" class="quiz-nav-btn" data-qid="<?= (int)$q['id'] ?>"><?= $idx + 1 ?></button>
              <?php endforeach; ?>
            </div>

            <div class="d-flex flex-wrap gap-3 small text-muted mb-3">
              <span><span class="d-inline-block rounded" style="width:12px;height:12px;background:#16a34a;"></span> Answered</span>
              <span><span class="d-inline-block rounded" style="width:12px;height:12px;background:#f59e0b;"></span> Flagged</span>
              <span><span class="d-inline-block rounded border" style="width:12px;height:12px;background:#f8fafc;"></span> Unanswered</span>
            </div>

            <button type="button" class="btn btn-danger w-100 rounded-pill fw-bold" style="background:#7A1418;border-color:#7A1418;" data-bs-toggle="modal" data-bs-target="#quizSubmitModal">
              <i class="bi bi-send-check-fill me-1"></i> Submit Quiz
            </button>
          </div>
        </div>
      </div>

      <!-- Hidden Submit Form (used by confirmation modal & timer auto-submit) -->
      <form id="quizSubmitForm" action="index.php?page=quiz_submit" method="POST" class="d-none">
        <?= Csrf::field() ?>
        <input type="hidden" name="attempt_id" value="<?= (int)$attempt['id'] ?>">
        <input type="hidden" name="auto_submit" id="quizAutoSubmitInput" value="0">
      </form>
    </div>
  </main>
</div>

<!-- Submit Confirmation Modal -->
<div class="modal fade" id="quizSubmitModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content rounded-4 border-0 shadow">
      <div class="modal-header text-white" style="background:#7A1418;">
        <h5 class="modal-title fw-bold"><i class="bi bi-check2-circle me-2 text-warning"></i>Submit Quiz?</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body p-4">
        <p class="small text-muted mb-3">Please review your progress before submitting. Once submitted, you cannot change your answers for this attempt.</p>
        <div id="quizSubmitSummary"></div>
      </div>
      <div class="modal-footer bg-light">
        <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3" data-bs-dismiss="modal">Keep Reviewing</button>
        <button type="button" class="btn btn-danger btn-sm rounded-pill px-4 fw-bold" style="background:#7A1418;border-color:#7A1418;" onclick="document.getElementById('quizSubmitForm').submit();">
          Confirm &amp; Submit
        </button>
      </div>
    </div>
  </div>
</div>

<script src="assets/js/quiz.js?v=<?= file_exists(__DIR__ . '/../../../assets/js/quiz.js') ? filemtime(__DIR__ . '/../../../assets/js/quiz.js') : time() ?>"></script>
<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
