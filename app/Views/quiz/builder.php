<?php
/**
 * Google Forms-Style Quiz Builder (Questions, Bulk Import, Question Bank & Settings)
 * NVTI Baddegama National Diploma Portal
 */
require_once __DIR__ . '/../layouts/header.php';
require_once __DIR__ . '/../layouts/navbar.php';

$isTimed = ((int)$quiz['is_timed'] === 1 && (int)$quiz['time_limit_minutes'] > 0);
$availFromVal = !empty($quiz['available_from']) ? date('Y-m-d\TH:i', strtotime((string)$quiz['available_from'])) : '';
$availUntilVal = !empty($quiz['available_until']) ? date('Y-m-d\TH:i', strtotime((string)$quiz['available_until'])) : '';
?>

<div class="app-wrapper">
  <?php require_once __DIR__ . '/../layouts/sidebar.php'; ?>

  <main class="main-content">
    <div class="container-fluid">
      <?= Flash::render() ?>

      <!-- Top Quiz Header Card -->
      <div class="gf-card p-4 mb-4">
        <div class="d-flex flex-column flex-xl-row justify-content-between align-items-start align-items-xl-center gap-3">
          <div class="min-w-0">
            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
              <a href="index.php?page=quiz_manage" class="btn btn-sm btn-light border rounded-pill px-2.5"><i class="bi bi-arrow-left me-1"></i>All Quizzes</a>
              <?php if ($quiz['status'] === 'published'): ?>
                <span class="badge bg-success rounded-pill px-2.5"><i class="bi bi-broadcast me-1"></i>Published</span>
              <?php elseif ($quiz['status'] === 'closed'): ?>
                <span class="badge bg-secondary rounded-pill px-2.5"><i class="bi bi-lock-fill me-1"></i>Closed</span>
              <?php else: ?>
                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle rounded-pill px-2.5">Draft</span>
              <?php endif; ?>
              <?php if ($isTimed): ?>
                <span class="badge bg-dark text-white rounded-pill"><i class="bi bi-stopwatch me-1"></i>Timed: <?= (int)$quiz['time_limit_minutes'] ?> min</span>
              <?php else: ?>
                <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill"><i class="bi bi-infinity me-1"></i>No Time Limit</span>
              <?php endif; ?>
              <span class="badge bg-light text-dark border rounded-pill"><?= (int)$quiz['question_count'] ?> Question(s) &bull; <?= rtrim(rtrim(number_format((float)$quiz['total_marks'], 2), '0'), '.') ?> Marks</span>
            </div>
            <h4 class="fw-bold text-dark mb-1"><?= e($quiz['title']) ?></h4>
            <div class="small text-muted">
              <?= e($quiz['subject_code'] ? ($quiz['subject_code'] . ' — ' . $quiz['subject_name']) : 'General') ?>
              &bull; Batch: <?= e($quiz['class_name'] ?: 'All Active Batches') ?>
              &bull; Pass: <?= e($quiz['pass_percentage']) ?>%
              &bull; Attempts: <?= (int)$quiz['max_attempts'] === 0 ? 'Unlimited' : (int)$quiz['max_attempts'] ?>
            </div>
          </div>

          <div class="d-flex flex-wrap gap-2 flex-shrink-0">
            <button type="button" class="btn btn-sm btn-outline-dark rounded-pill px-3 fw-semibold" data-bs-toggle="modal" data-bs-target="#editQuizSettingsModal">
              <i class="bi bi-gear me-1"></i> Settings
            </button>
            <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-semibold" data-bs-toggle="modal" data-bs-target="#bulkImportModal">
              <i class="bi bi-upload me-1"></i> Bulk Import
            </button>
            <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3 fw-semibold" data-bs-toggle="modal" data-bs-target="#questionBankModal">
              <i class="bi bi-collection me-1"></i> Question Bank
            </button>
            <a href="index.php?page=quiz_responses&amp;id=<?= (int)$quiz['id'] ?>" class="btn btn-sm btn-outline-info rounded-pill px-3 fw-semibold">
              <i class="bi bi-bar-chart-fill me-1"></i> Responses (<?= (int)$quiz['attempt_count'] ?>)
            </a>
            <?php if ($quiz['status'] !== 'published'): ?>
              <form action="index.php?page=quiz_toggle_status" method="POST" class="d-inline">
                <?= Csrf::field() ?>
                <input type="hidden" name="quiz_id" value="<?= (int)$quiz['id'] ?>">
                <input type="hidden" name="status" value="published">
                <input type="hidden" name="return_to_builder" value="1">
                <button type="submit" class="btn btn-sm btn-success rounded-pill px-3 fw-bold">
                  <i class="bi bi-broadcast me-1"></i> Publish Quiz
                </button>
              </form>
            <?php else: ?>
              <form action="index.php?page=quiz_toggle_status" method="POST" class="d-inline">
                <?= Csrf::field() ?>
                <input type="hidden" name="quiz_id" value="<?= (int)$quiz['id'] ?>">
                <input type="hidden" name="status" value="closed">
                <input type="hidden" name="return_to_builder" value="1">
                <button type="submit" class="btn btn-sm btn-secondary rounded-pill px-3 fw-bold">
                  <i class="bi bi-lock-fill me-1"></i> Close Quiz
                </button>
              </form>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <div class="row g-4">
        <!-- ADD / EDIT QUESTION FORM -->
        <div class="col-12 col-xl-5">
          <div class="gf-card p-4 position-sticky" style="top: 76px;">
            <div class="d-flex justify-content-between align-items-center mb-3">
              <h6 class="fw-bold text-dark mb-0" id="qFormHeading"><i class="bi bi-plus-circle-fill text-danger me-2"></i>Add New Question</h6>
              <button type="button" id="qCancelEditBtn" class="btn btn-sm btn-outline-secondary rounded-pill px-2.5 d-none">Cancel Edit</button>
            </div>

            <form action="index.php?page=quiz_save_question" method="POST" enctype="multipart/form-data" id="quizQuestionForm">
              <?= Csrf::field() ?>
              <input type="hidden" name="quiz_id" value="<?= (int)$quiz['id'] ?>">
              <input type="hidden" name="question_id" id="qEditId" value="0">

              <div class="row g-2 mb-3">
                <div class="col-8">
                  <label class="form-label small fw-bold mb-1">Question Type</label>
                  <select name="question_type" id="qTypeSelect" class="form-select form-select-sm">
                    <?php foreach (QuizManager::QUESTION_TYPES as $tk => $tl): ?>
                      <option value="<?= e($tk) ?>"><?= e($tl) ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div class="col-4">
                  <label class="form-label small fw-bold mb-1">Marks</label>
                  <input type="number" name="marks" step="0.5" min="0.5" max="100" value="1" class="form-control form-control-sm" required>
                </div>
              </div>

              <div class="mb-3">
                <label class="form-label small fw-bold mb-1">Question Text *</label>
                <textarea name="question_text" rows="3" class="form-control form-control-sm" required placeholder="Type your question here..."></textarea>
              </div>

              <!-- Code Snippet Block (Code MCQ) -->
              <div id="qCodeWrap" class="mb-3 p-3 rounded-3 bg-dark text-light d-none">
                <div class="d-flex justify-content-between align-items-center mb-2">
                  <label class="form-label small fw-bold mb-0"><i class="bi bi-code-slash me-1"></i>Code Snippet</label>
                  <select name="code_lang" class="form-select form-select-sm bg-dark text-light border-secondary py-0" style="width:auto;">
                    <?php foreach (QuizManager::CODE_LANGS as $lg): ?>
                      <option value="<?= e($lg) ?>"><?= strtoupper(e($lg)) ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <textarea name="code_snippet" rows="4" class="form-control form-control-sm bg-dark text-light border-secondary font-monospace" placeholder="Paste PHP / SQL / HTML / JS code here..."></textarea>
              </div>

              <!-- Options Block (MCQ, Multi-Select, Code MCQ) -->
              <div id="qOptionsWrap" class="mb-3">
                <label class="form-label small fw-bold mb-1">Answer Options <span class="text-muted fw-normal">(Mark correct answer)</span></label>
                <?php foreach (['A', 'B', 'C', 'D', 'E', 'F'] as $idx => $key): ?>
                  <div class="input-group input-group-sm mb-2">
                    <span class="input-group-text js-corr-single-wrap" title="Mark as correct">
                      <input class="form-check-input mt-0" type="radio" name="correct_single" value="<?= $key ?>" <?= $idx === 0 ? 'checked' : '' ?>>
                    </span>
                    <span class="input-group-text js-corr-multi-wrap d-none" title="Check if correct">
                      <input class="form-check-input mt-0" type="checkbox" name="correct_multi[]" value="<?= $key ?>">
                    </span>
                    <span class="input-group-text fw-bold" style="width:32px;justify-content:center;"><?= $key ?></span>
                    <input type="text" name="options[<?= $key ?>]" class="form-control" placeholder="Option <?= $key ?><?= $idx >= 4 ? ' (optional)' : '' ?>">
                  </div>
                <?php endforeach; ?>
              </div>

              <!-- True / False Block -->
              <div id="qTfWrap" class="mb-3 d-none">
                <label class="form-label small fw-bold mb-1">Correct Answer</label>
                <div class="d-flex gap-3">
                  <label class="form-check border rounded-3 px-3 py-2 flex-fill">
                    <input class="form-check-input" type="radio" name="correct_tf" value="T" checked>
                    <span class="form-check-label fw-bold text-success">True</span>
                  </label>
                  <label class="form-check border rounded-3 px-3 py-2 flex-fill">
                    <input class="form-check-input" type="radio" name="correct_tf" value="F">
                    <span class="form-check-label fw-bold text-danger">False</span>
                  </label>
                </div>
              </div>

              <!-- Short Answer Block -->
              <div id="qShortWrap" class="mb-3 d-none">
                <label class="form-label small fw-bold mb-1">Accepted Answer(s) *</label>
                <input type="text" name="correct_short" class="form-control form-control-sm" placeholder="e.g., HyperText Transfer Protocol, HTTP">
                <small class="text-muted">Separate multiple acceptable answers with commas (case-insensitive match).</small>
              </div>

              <!-- Diagram / Image Upload -->
              <div class="mb-3">
                <label class="form-label small fw-bold mb-1"><i class="bi bi-image me-1"></i>Diagram / Screenshot (Optional, Max 5MB)</label>
                <input type="file" name="question_image" class="form-control form-control-sm" accept=".jpg,.jpeg,.png,.webp,.gif">
                <div id="qExistingImgWrap" class="mt-2 d-none p-2 rounded border bg-light d-flex align-items-center gap-2">
                  <img id="qExistingImgPreview" src="" alt="Existing" style="height:48px;border-radius:6px;">
                  <label class="form-check-label small text-danger ms-auto">
                    <input type="checkbox" name="remove_image" value="1" id="qRemoveImgChk" class="form-check-input me-1">Remove image
                  </label>
                </div>
              </div>

              <!-- Explanation -->
              <div class="mb-3">
                <label class="form-label small fw-bold mb-1">Answer Explanation (Optional)</label>
                <textarea name="explanation" rows="2" class="form-control form-control-sm" placeholder="Shown to students during answer review..."></textarea>
              </div>

              <div class="form-check mb-3">
                <input class="form-check-input" type="checkbox" name="in_question_bank" id="qInBankChk" value="1" checked>
                <label class="form-check-label small" for="qInBankChk">Save to reusable Question Bank</label>
              </div>

              <button type="submit" class="btn btn-danger w-100 rounded-pill fw-bold" style="background:#7A1418;border-color:#7A1418;">
                <i class="bi bi-check2-circle me-1"></i> Save Question
              </button>
            </form>
          </div>
        </div>

        <!-- EXISTING QUESTIONS LIST -->
        <div class="col-12 col-xl-7">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <h6 class="fw-bold text-dark mb-0"><i class="bi bi-list-check me-1 text-primary"></i>Quiz Questions (<?= count($questions) ?>)</h6>
            <span class="small text-muted">Total Marks: <strong><?= rtrim(rtrim(number_format((float)$quiz['total_marks'], 2), '0'), '.') ?></strong></span>
          </div>

          <?php if (empty($questions)): ?>
            <div class="card border-0 shadow-sm rounded-4 bg-white p-5 text-center text-muted">
              <i class="bi bi-patch-question fs-1 opacity-25 mb-2"></i>
              <h6 class="fw-bold text-dark">No Questions Added Yet</h6>
              <p class="small mb-0">Use the form on the left, click <strong>Bulk Import</strong> to upload a CSV or paste questions, or reuse items from the <strong>Question Bank</strong>.</p>
            </div>
          <?php else: ?>
            <?php foreach ($questions as $i => $q):
              $qPayload = $q;
              $qPayload['display_num'] = $i + 1;
            ?>
              <div class="gf-question-card">
                <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                  <div class="d-flex flex-wrap align-items-center gap-1">
                    <span class="badge bg-dark rounded-pill">Q<?= $i + 1 ?></span>
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill"><?= e(QuizManager::QUESTION_TYPES[$q['question_type']] ?? $q['question_type']) ?></span>
                    <span class="badge bg-light text-dark border rounded-pill"><?= rtrim(rtrim(number_format((float)$q['marks'], 2), '0'), '.') ?> mark<?= (float)$q['marks'] == 1 ? '' : 's' ?></span>
                  </div>
                  <div class="d-flex gap-1 flex-shrink-0">
                    <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-2.5 py-0.5 js-edit-question" data-question='<?= e(json_encode($qPayload, JSON_UNESCAPED_UNICODE)) ?>'>
                      <i class="bi bi-pencil"></i> Edit
                    </button>
                    <form action="index.php?page=quiz_delete_question" method="POST" class="d-inline" onsubmit="return confirm('Delete Question #<?= $i + 1 ?>?');">
                      <?= Csrf::field() ?>
                      <input type="hidden" name="quiz_id" value="<?= (int)$quiz['id'] ?>">
                      <input type="hidden" name="question_id" value="<?= (int)$q['id'] ?>">
                      <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-2.5 py-0.5">
                        <i class="bi bi-trash3"></i>
                      </button>
                    </form>
                  </div>
                </div>

                <div class="fw-semibold text-dark mb-2" style="white-space:pre-wrap;"><?= e($q['question_text']) ?></div>

                <?php if (!empty($q['code_snippet'])): ?>
                  <div class="quiz-code-block">
                    <div class="quiz-code-head"><?= strtoupper(e($q['code_lang'] ?: 'code')) ?></div>
                    <pre><code><?= e($q['code_snippet']) ?></code></pre>
                  </div>
                <?php endif; ?>

                <?php if (!empty($q['image_path'])): ?>
                  <img src="index.php?page=quiz_image&amp;id=<?= (int)$q['id'] ?>" alt="Question diagram" class="quiz-diagram-img" style="max-height:180px;">
                <?php endif; ?>

                <?php if ($q['question_type'] === 'short_answer'): ?>
                  <div class="p-2 rounded-3 bg-success-subtle border border-success-subtle small text-success-emphasis">
                    <strong><i class="bi bi-check-circle-fill me-1"></i>Accepted:</strong> <?= e(implode(' | ', $q['correct_answers'])) ?>
                  </div>
                <?php else: ?>
                  <div class="d-flex flex-column gap-1">
                    <?php foreach ($q['options'] as $opt):
                      $isCorr = in_array($opt['key'], $q['correct_answers'], true);
                    ?>
                      <div class="px-3 py-1.5 rounded-3 small border <?= $isCorr ? 'bg-success-subtle border-success text-success-emphasis fw-semibold' : 'bg-light border-light-subtle text-dark' ?>">
                        <?php if ($isCorr): ?><i class="bi bi-check-circle-fill text-success me-1"></i><?php else: ?><i class="bi bi-circle text-muted me-1"></i><?php endif; ?>
                        <strong><?= e($opt['key']) ?>.</strong> <?= e($opt['text']) ?>
                      </div>
                    <?php endforeach; ?>
                  </div>
                <?php endif; ?>

                <?php if (!empty($q['explanation'])): ?>
                  <div class="mt-2 small text-muted fst-italic"><i class="bi bi-lightbulb text-warning me-1"></i><strong>Explanation:</strong> <?= e($q['explanation']) ?></div>
                <?php endif; ?>
              </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </main>
</div>

<!-- Edit Quiz Settings Modal -->
<div class="modal fade" id="editQuizSettingsModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
    <form action="index.php?page=quiz_save" method="POST" class="modal-content rounded-4 border-0 shadow">
      <?= Csrf::field() ?>
      <input type="hidden" name="quiz_id" value="<?= (int)$quiz['id'] ?>">
      <input type="hidden" name="status" value="<?= e($quiz['status']) ?>">
      <input type="hidden" name="return_to_builder" value="1">
      <div class="modal-header text-white" style="background:#7A1418;">
        <h5 class="modal-title fw-bold"><i class="bi bi-gear me-2"></i>Edit Quiz Settings</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body p-4">
          <div class="row g-3">
            <div class="col-12">
              <label class="form-label small fw-bold">Quiz Title *</label>
              <input type="text" name="title" class="form-control" required maxlength="220" value="<?= e($quiz['title']) ?>">
            </div>
            <div class="col-12">
              <label class="form-label small fw-bold">Description / Instructions</label>
              <textarea name="description" class="form-control form-control-sm" rows="2"><?= e($quiz['description'] ?? '') ?></textarea>
            </div>
            <div class="col-12 col-md-4">
              <label class="form-label small fw-bold">Quiz Type</label>
              <select name="quiz_type" class="form-select form-select-sm">
                <?php foreach (QuizManager::QUIZ_TYPES as $tk => $tl): ?>
                  <option value="<?= e($tk) ?>" <?= $quiz['quiz_type'] === $tk ? 'selected' : '' ?>><?= e($tl) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-12 col-md-4">
              <label class="form-label small fw-bold">Subject</label>
              <select name="subject_id" class="form-select form-select-sm">
                <option value="">General</option>
                <?php foreach ($subjects as $s): ?>
                  <option value="<?= (int)$s['id'] ?>" <?= (int)$quiz['subject_id'] === (int)$s['id'] ? 'selected' : '' ?>><?= e($s['subject_code']) ?> — <?= e($s['subject_name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-12 col-md-4">
              <label class="form-label small fw-bold">Target Batch</label>
              <select name="class_id" class="form-select form-select-sm">
                <option value="">All Active Batches</option>
                <?php foreach ($classes as $c): ?>
                  <option value="<?= (int)$c['id'] ?>" <?= (int)$quiz['class_id'] === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['class_name']) ?> — <?= ($c['status'] ?? '') === 'active' ? 'Active' : 'Archived' ?> (<?= (int)($c['student_count'] ?? 0) ?> students)</option>
                <?php endforeach; ?>
              </select>
            </div>

            <!-- Timer Mode Switch -->
            <div class="col-12">
              <label class="form-label small fw-bold d-block mb-2">Timer Mode *</label>
              <div class="row g-2" data-timer-toggle-group data-timer-target="editQuizMinutesWrap">
                <div class="col-12 col-md-6">
                  <label class="quiz-mode-card">
                    <input type="radio" name="is_timed" value="0" <?= !$isTimed ? 'checked' : '' ?> class="form-check-input mt-1">
                    <div>
                      <div class="fw-bold text-dark small"><i class="bi bi-infinity text-success me-1"></i>No Time Limit (Untimed)</div>
                      <div class="text-muted" style="font-size:0.74rem;">Students take as much time as they need.</div>
                    </div>
                  </label>
                </div>
                <div class="col-12 col-md-6">
                  <label class="quiz-mode-card">
                    <input type="radio" name="is_timed" value="1" <?= $isTimed ? 'checked' : '' ?> class="form-check-input mt-1">
                    <div>
                      <div class="fw-bold text-dark small"><i class="bi bi-stopwatch-fill text-danger me-1"></i>Timed Exam (Countdown)</div>
                      <div class="text-muted" style="font-size:0.74rem;">Auto-submits when countdown hits 0.</div>
                    </div>
                  </label>
                </div>
              </div>
              <div id="editQuizMinutesWrap" class="mt-2 p-3 rounded-3 bg-light border <?= $isTimed ? '' : 'd-none' ?>">
                <label class="form-label small fw-bold mb-1">Time Limit (Minutes)</label>
                <input type="number" name="time_limit_minutes" class="form-control form-control-sm" style="max-width:130px;" min="1" max="360" value="<?= (int)($quiz['time_limit_minutes'] ?: 30) ?>">
              </div>
            </div>

            <div class="col-6 col-md-3">
              <label class="form-label small fw-bold">Pass Mark (%)</label>
              <input type="number" name="pass_percentage" class="form-control form-control-sm" min="1" max="100" value="<?= e($quiz['pass_percentage']) ?>">
            </div>
            <div class="col-6 col-md-3">
              <label class="form-label small fw-bold">Max Attempts</label>
              <select name="max_attempts" class="form-select form-select-sm">
                <?php foreach ([1 => '1 Attempt', 2 => '2 Attempts', 3 => '3 Attempts', 5 => '5 Attempts', 0 => 'Unlimited'] as $av => $al): ?>
                  <option value="<?= $av ?>" <?= (int)$quiz['max_attempts'] === $av ? 'selected' : '' ?>><?= $al ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-12 col-md-3">
              <label class="form-label small fw-bold">Result Release</label>
              <select name="show_results_mode" class="form-select form-select-sm">
                <option value="immediate" <?= $quiz['show_results_mode'] === 'immediate' ? 'selected' : '' ?>>Score + Answers Immediately</option>
                <option value="score_only" <?= $quiz['show_results_mode'] === 'score_only' ? 'selected' : '' ?>>Score Only</option>
                <option value="after_close" <?= $quiz['show_results_mode'] === 'after_close' ? 'selected' : '' ?>>After Quiz Closes</option>
              </select>
            </div>
            <div class="col-12 col-md-3">
              <label class="form-label small fw-bold">Exam PIN</label>
              <input type="text" name="access_code" class="form-control form-control-sm" maxlength="40" value="<?= e($quiz['access_code'] ?? '') ?>">
            </div>
            <div class="col-6">
              <label class="form-label small fw-bold">Open From</label>
              <input type="datetime-local" name="available_from" class="form-control form-control-sm" value="<?= e($availFromVal) ?>">
            </div>
            <div class="col-6">
              <label class="form-label small fw-bold">Close At</label>
              <input type="datetime-local" name="available_until" class="form-control form-control-sm" value="<?= e($availUntilVal) ?>">
            </div>
            <div class="col-12 pt-2 border-top d-flex flex-wrap gap-4">
              <div class="form-check form-switch">
                <input class="form-check-input" type="checkbox" name="shuffle_questions" id="eShufQ" value="1" <?= (int)$quiz['shuffle_questions'] === 1 ? 'checked' : '' ?>>
                <label class="form-check-label small fw-semibold" for="eShufQ">Shuffle Questions</label>
              </div>
              <div class="form-check form-switch">
                <input class="form-check-input" type="checkbox" name="shuffle_options" id="eShufO" value="1" <?= (int)$quiz['shuffle_options'] === 1 ? 'checked' : '' ?>>
                <label class="form-check-label small fw-semibold" for="eShufO">Shuffle Options</label>
              </div>
              <div class="form-check form-switch">
                <input class="form-check-input" type="checkbox" name="track_tab_switches" id="eTabTrack" value="1" <?= (int)$quiz['track_tab_switches'] === 1 ? 'checked' : '' ?>>
                <label class="form-check-label small fw-semibold" for="eTabTrack">Track Tab Switches</label>
              </div>
            </div>
          </div>
        </div>
        <div class="modal-footer bg-light">
          <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-danger btn-sm rounded-pill px-4 fw-bold" style="background:#7A1418;border-color:#7A1418;">Save Changes</button>
        </div>
    </form>
  </div>
</div>

<!-- Bulk Import Modal (CSV & Quick Copy-Paste Text) -->
<div class="modal fade" id="bulkImportModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content rounded-4 border-0 shadow">
      <div class="modal-header bg-dark text-white">
        <h5 class="modal-title fw-bold"><i class="bi bi-upload me-2 text-warning"></i>Bulk Import Questions</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body p-4">
        <ul class="nav nav-pills mb-3 gap-2" role="tablist">
          <li class="nav-item"><button class="nav-link active rounded-pill px-3 py-1 small fw-bold" data-bs-toggle="pill" data-bs-target="#tabImportCsv" type="button"><i class="bi bi-filetype-csv me-1"></i>Upload CSV</button></li>
          <li class="nav-item"><button class="nav-link rounded-pill px-3 py-1 small fw-bold" data-bs-toggle="pill" data-bs-target="#tabImportText" type="button"><i class="bi bi-clipboard-plus me-1"></i>Quick Paste Text</button></li>
        </ul>
        <div class="tab-content">
          <div class="tab-pane fade show active" id="tabImportCsv">
            <form action="index.php?page=quiz_import_questions" method="POST" enctype="multipart/form-data">
              <?= Csrf::field() ?>
              <input type="hidden" name="quiz_id" value="<?= (int)$quiz['id'] ?>">
              <input type="hidden" name="import_mode" value="csv">
              <div class="alert alert-light border small">
                <strong>CSV Columns:</strong> <code>type,question,opt_a,opt_b,opt_c,opt_d,correct,marks,explanation,code_lang,code_snippet</code><br>
                <a href="index.php?page=quiz_sample_csv" class="fw-bold text-decoration-none"><i class="bi bi-download me-1"></i>Download Sample CSV Template</a>
              </div>
              <input type="file" name="csv_file" class="form-control mb-3" accept=".csv" required>
              <button type="submit" class="btn btn-primary rounded-pill px-4 fw-bold"><i class="bi bi-cloud-upload me-1"></i>Import CSV</button>
            </form>
          </div>
          <div class="tab-pane fade" id="tabImportText">
            <form action="index.php?page=quiz_import_questions" method="POST">
              <?= Csrf::field() ?>
              <input type="hidden" name="quiz_id" value="<?= (int)$quiz['id'] ?>">
              <input type="hidden" name="import_mode" value="text">
              <div class="alert alert-light border small">
                Separate each question with a blank line: <code>Q: ...</code>, <code>A) ...</code>, <code>B) ...</code>, <code>ANS: B</code> (or <code>ANS: A,C</code> for multi-select), optional <code>MARKS: 2</code>, <code>EXP: ...</code>
              </div>
              <textarea name="bulk_text" rows="8" class="form-control font-monospace small mb-3" required placeholder="Q: Which HTML tag creates a hyperlink?
A) <link>
B) <a>
C) <href>
D) <url>
ANS: B
MARKS: 1
EXP: The <a> anchor tag creates hyperlinks."></textarea>
              <button type="submit" class="btn btn-primary rounded-pill px-4 fw-bold"><i class="bi bi-magic me-1"></i>Parse &amp; Import Questions</button>
            </form>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Reusable Question Bank Modal -->
<div class="modal fade" id="questionBankModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
    <form action="index.php?page=quiz_import_bank" method="POST" class="modal-content rounded-4 border-0 shadow">
      <?= Csrf::field() ?>
      <input type="hidden" name="quiz_id" value="<?= (int)$quiz['id'] ?>">
      <div class="modal-header bg-primary text-white">
        <h5 class="modal-title fw-bold"><i class="bi bi-collection me-2"></i>Import from Question Bank</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body p-3">
          <?php if (empty($bankQuestions)): ?>
            <div class="text-center text-muted small py-5">No reusable questions found in other quizzes yet.</div>
          <?php else: ?>
            <div class="form-check mb-2 pb-2 border-bottom">
              <input type="checkbox" class="form-check-input" id="bankCheckAll">
              <label class="form-check-label small fw-bold" for="bankCheckAll">Select All (<?= count($bankQuestions) ?>)</label>
            </div>
            <div class="d-flex flex-column gap-2" style="max-height:420px;overflow-y:auto;">
              <?php foreach ($bankQuestions as $bq): ?>
                <label class="p-2.5 rounded-3 border bg-light d-flex align-items-start gap-2 mb-0" style="cursor:pointer;">
                  <input type="checkbox" name="bank_question_ids[]" value="<?= (int)$bq['id'] ?>" class="form-check-input mt-1 js-bank-check">
                  <div class="min-w-0">
                    <div class="small fw-semibold text-dark"><?= e($bq['question_text']) ?></div>
                    <div class="text-muted" style="font-size:0.72rem;">
                      <?= e(QuizManager::QUESTION_TYPES[$bq['question_type']] ?? $bq['question_type']) ?>
                      &bull; <?= e($bq['subject_code'] ?: 'General') ?>
                      &bull; From: <?= e($bq['quiz_title']) ?>
                    </div>
                  </div>
                </label>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
        <div class="modal-footer bg-light">
          <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary btn-sm rounded-pill px-4 fw-bold" <?= empty($bankQuestions) ? 'disabled' : '' ?>>Copy Selected Questions</button>
        </div>
    </form>
  </div>
</div>

<script src="assets/js/quiz.js?v=<?= file_exists(__DIR__ . '/../../../assets/js/quiz.js') ? filemtime(__DIR__ . '/../../../assets/js/quiz.js') : time() ?>"></script>
<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
