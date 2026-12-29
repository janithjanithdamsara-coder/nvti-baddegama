<?php
/**
 * Google Forms-Style Quiz Responses & Analytics Dashboard
 * NVTI Baddegama National Diploma Portal
 */
require_once __DIR__ . '/../layouts/header.php';
require_once __DIR__ . '/../layouts/navbar.php';

$summary = $analytics['summary'];
$buckets = $analytics['buckets'];
$qStats = $analytics['question_stats'];
$attempts = $analytics['attempts'];
$totalSub = max(1, (int)$summary['total_attempts']);
?>

<div class="app-wrapper">
  <?php require_once __DIR__ . '/../layouts/sidebar.php'; ?>

  <main class="main-content">
    <div class="container-fluid">
      <?= Flash::render() ?>

      <!-- Header -->
      <div class="gf-card p-4 mb-4">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3">
          <div>
            <div class="d-flex flex-wrap gap-2 mb-2">
              <a href="index.php?page=quiz_manage" class="btn btn-sm btn-light border rounded-pill px-2.5"><i class="bi bi-arrow-left me-1"></i>All Quizzes</a>
              <a href="index.php?page=quiz_builder&amp;id=<?= (int)$quiz['id'] ?>" class="btn btn-sm btn-outline-danger rounded-pill px-2.5"><i class="bi bi-pencil-square me-1"></i>Builder</a>
              <?php if ((int)$quiz['is_timed'] === 1): ?>
                <span class="badge bg-dark rounded-pill px-2.5"><i class="bi bi-stopwatch me-1"></i><?= (int)$quiz['time_limit_minutes'] ?> min</span>
              <?php else: ?>
                <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2.5"><i class="bi bi-infinity me-1"></i>No Time Limit</span>
              <?php endif; ?>
            </div>
            <h4 class="fw-bold text-dark mb-0"><i class="bi bi-bar-chart-fill text-primary me-2"></i><?= e($quiz['title']) ?> — Responses</h4>
            <small class="text-muted">Pass threshold: <?= e($quiz['pass_percentage']) ?>% &bull; Total marks: <?= rtrim(rtrim(number_format((float)$quiz['total_marks'], 2), '0'), '.') ?></small>
          </div>
          <a href="index.php?page=quiz_export_csv&amp;id=<?= (int)$quiz['id'] ?>" class="btn btn-success rounded-pill px-4 fw-bold">
            <i class="bi bi-file-earmark-spreadsheet-fill me-1"></i> Export Marksheet (CSV)
          </a>
        </div>
      </div>

      <!-- KPI Cards -->
      <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3">
          <div class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100">
            <div class="text-muted small fw-semibold mb-1">Submissions</div>
            <div class="h3 fw-bold text-dark mb-0"><?= (int)$summary['total_attempts'] ?></div>
            <small class="text-muted"><?= (int)$summary['unique_students'] ?> unique student(s)</small>
          </div>
        </div>
        <div class="col-6 col-xl-3">
          <div class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100">
            <div class="text-muted small fw-semibold mb-1">Class Average</div>
            <div class="h3 fw-bold text-primary mb-0"><?= e($summary['avg_percentage']) ?>%</div>
            <small class="text-muted">Avg time: <?= e(QuizManager::formatDuration((int)$summary['avg_time_seconds'])) ?></small>
          </div>
        </div>
        <div class="col-6 col-xl-3">
          <div class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100">
            <div class="text-muted small fw-semibold mb-1">Pass Rate</div>
            <div class="h3 fw-bold text-success mb-0"><?= e($summary['pass_rate']) ?>%</div>
            <small class="text-muted"><?= (int)$summary['pass_count'] ?> passed</small>
          </div>
        </div>
        <div class="col-6 col-xl-3">
          <div class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100">
            <div class="text-muted small fw-semibold mb-1">Highest / Lowest</div>
            <div class="h3 fw-bold text-dark mb-0"><?= e($summary['highest_percentage']) ?>% <span class="fs-6 text-muted">/ <?= e($summary['lowest_percentage']) ?>%</span></div>
            <small class="<?= (int)$summary['flagged_tab_attempts'] > 0 ? 'text-danger fw-semibold' : 'text-muted' ?>">
              <?= (int)$summary['flagged_tab_attempts'] ?> attempt(s) with tab switches
            </small>
          </div>
        </div>
      </div>

      <!-- Analytics Row -->
      <div class="row g-4 mb-4">
        <div class="col-12 col-lg-5">
          <div class="card border-0 shadow-sm rounded-4 bg-white h-100">
            <div class="card-header bg-white border-bottom py-3 px-4">
              <h6 class="fw-bold text-dark mb-0"><i class="bi bi-pie-chart-fill text-danger me-2"></i>Score Distribution</h6>
            </div>
            <div class="card-body p-4 d-flex flex-column justify-content-center gap-3">
              <?php
                $barColors = [
                    '0-39%'   => '#dc2626',
                    '40-59%'  => '#f59e0b',
                    '60-79%'  => '#2563eb',
                    '80-100%' => '#16a34a',
                ];
                foreach ($buckets as $label => $cnt):
                  $w = (int)$summary['total_attempts'] > 0 ? round(($cnt / $totalSub) * 100) : 0;
              ?>
                <div>
                  <div class="d-flex justify-content-between small fw-semibold mb-1">
                    <span><?= e($label) ?></span>
                    <span><?= (int)$cnt ?> (<?= $w ?>%)</span>
                  </div>
                  <div class="quiz-dist-bar-wrap">
                    <div class="quiz-dist-bar" style="width:<?= $w ?>%;background:<?= $barColors[$label] ?>;"></div>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          </div>
        </div>

        <div class="col-12 col-lg-7">
          <div class="card border-0 shadow-sm rounded-4 bg-white h-100">
            <div class="card-header bg-white border-bottom py-3 px-4">
              <h6 class="fw-bold text-dark mb-0"><i class="bi bi-exclamation-triangle-fill text-warning me-2"></i>Most Missed Questions</h6>
            </div>
            <div class="card-body p-0">
              <?php if (empty($qStats)): ?>
                <div class="text-center text-muted small py-5">No question statistics yet.</div>
              <?php else: ?>
                <div class="table-responsive" style="max-height:290px;overflow-y:auto;">
                  <table class="table table-sm table-hover align-middle mb-0">
                    <thead class="table-light sticky-top">
                      <tr class="small text-muted text-uppercase">
                        <th class="ps-3">Question</th>
                        <th class="text-center">Correct</th>
                        <th class="text-center">Wrong</th>
                        <th class="text-end pe-3">Accuracy</th>
                      </tr>
                    </thead>
                    <tbody class="small">
                      <?php foreach ($qStats as $qs):
                        $acc = (float)$qs['accuracy_pct'];
                        $accCls = $acc >= 75 ? 'text-success' : ($acc >= 45 ? 'text-warning-emphasis' : 'text-danger');
                      ?>
                        <tr>
                          <td class="ps-3" style="max-width:300px;">
                            <div class="text-truncate fw-semibold text-dark"><?= e($qs['question_text']) ?></div>
                          </td>
                          <td class="text-center text-success fw-bold"><?= (int)$qs['correct_count'] ?></td>
                          <td class="text-center text-danger fw-bold"><?= (int)$qs['wrong_count'] ?></td>
                          <td class="text-end pe-3 fw-bold <?= $accCls ?>"><?= e($acc) ?>%</td>
                        </tr>
                      <?php endforeach; ?>
                    </tbody>
                  </table>
                </div>
              <?php endif; ?>
            </div>
          </div>
        </div>
      </div>

      <!-- Student Attempts Table -->
      <div class="card border-0 shadow-sm rounded-4 bg-white">
        <div class="card-header bg-white border-bottom py-3 px-4 d-flex justify-content-between align-items-center">
          <h6 class="fw-bold text-dark mb-0"><i class="bi bi-people-fill text-primary me-2"></i>Individual Student Responses</h6>
          <span class="badge bg-light text-dark border"><?= count($attempts) ?> Record(s)</span>
        </div>
        <div class="card-body p-0">
          <?php if (empty($attempts)): ?>
            <div class="text-center text-muted small py-5">No students have attempted this quiz yet.</div>
          <?php else: ?>
            <div class="table-responsive">
              <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                  <tr class="small text-muted text-uppercase">
                    <th class="ps-3">Student</th>
                    <th>Batch</th>
                    <th class="text-center">#</th>
                    <th class="text-center">Score</th>
                    <th class="text-center">Result</th>
                    <th class="text-center">Time</th>
                    <th class="text-center">Tab Switches</th>
                    <th>Submitted</th>
                    <th class="text-end pe-3">Actions</th>
                  </tr>
                </thead>
                <tbody class="small">
                  <?php foreach ($attempts as $a): ?>
                    <tr>
                      <td class="ps-3">
                        <div class="fw-semibold text-dark"><?= e($a['student_name']) ?></div>
                        <small class="text-muted"><?= e($a['student_code'] ?: $a['student_email']) ?></small>
                      </td>
                      <td><?= e($a['class_name'] ?: '—') ?></td>
                      <td class="text-center">#<?= (int)$a['attempt_number'] ?></td>
                      <td class="text-center fw-bold">
                        <?php if ($a['status'] === 'in_progress'): ?>
                          <span class="text-muted">—</span>
                        <?php else: ?>
                          <?= e($a['obtained_marks']) ?> / <?= e($a['total_marks']) ?>
                          <div class="text-muted" style="font-size:0.72rem;"><?= e($a['percentage']) ?>%</div>
                        <?php endif; ?>
                      </td>
                      <td class="text-center">
                        <?php if ($a['status'] === 'in_progress'): ?>
                          <span class="badge bg-info-subtle text-info-emphasis rounded-pill">In Progress</span>
                        <?php elseif ((int)$a['passed'] === 1): ?>
                          <span class="badge bg-success rounded-pill px-2.5">PASS</span>
                        <?php else: ?>
                          <span class="badge bg-danger rounded-pill px-2.5">FAIL</span>
                        <?php endif; ?>
                      </td>
                      <td class="text-center"><?= e(QuizManager::formatDuration((int)$a['time_spent_seconds'])) ?></td>
                      <td class="text-center">
                        <?php if ((int)$a['tab_switches'] > 0): ?>
                          <span class="badge <?= (int)$a['tab_switches'] >= 3 ? 'bg-danger' : 'bg-warning text-dark' ?> rounded-pill">
                            <i class="bi bi-exclamation-triangle-fill me-1"></i><?= (int)$a['tab_switches'] ?>
                          </span>
                        <?php else: ?>
                          <span class="text-muted">0</span>
                        <?php endif; ?>
                      </td>
                      <td class="text-muted">
                        <?= !empty($a['submitted_at']) ? e(date('M j, g:i A', strtotime((string)$a['submitted_at']))) : '—' ?>
                        <?php if ($a['status'] === 'auto_submitted'): ?>
                          <div class="badge bg-secondary-subtle text-secondary" style="font-size:0.62rem;">Auto-submitted</div>
                        <?php endif; ?>
                      </td>
                      <td class="text-end pe-3">
                        <div class="d-inline-flex gap-1">
                          <?php if ($a['status'] !== 'in_progress'): ?>
                            <a href="index.php?page=quiz_result&amp;attempt=<?= (int)$a['id'] ?>" class="btn btn-sm btn-outline-primary rounded-pill px-2.5 py-0.5">
                              Review
                            </a>
                          <?php endif; ?>
                          <form action="index.php?page=quiz_delete_attempt" method="POST" class="d-inline" onsubmit="return confirm('Delete this attempt so the student can retake?');">
                            <?= Csrf::field() ?>
                            <input type="hidden" name="quiz_id" value="<?= (int)$quiz['id'] ?>">
                            <input type="hidden" name="attempt_id" value="<?= (int)$a['id'] ?>">
                            <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-2.5 py-0.5" title="Delete / Allow Retake">
                              <i class="bi bi-trash3"></i>
                            </button>
                          </form>
                        </div>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </main>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
