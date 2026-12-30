<?php

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/csrf.php';

require_login();

$page_title = 'Grades Management';

$search = trim($_GET['search'] ?? '');

$sql = "
    SELECT
        g.id,
        g.assessment_name,
        g.score,
        g.max_score,
        g.remarks,
        g.created_at,
        s.student_id,
        s.first_name,
        s.last_name,
        c.course_code,
        c.course_name
    FROM grades g
    INNER JOIN students s ON s.id = g.student_id
    INNER JOIN courses c ON c.id = g.course_id
";

$params = [];

if ($search !== '') {
    $sql .= "
        WHERE
            s.student_id LIKE :student_id
            OR s.first_name LIKE :first_name
            OR s.last_name LIKE :last_name
            OR c.course_code LIKE :course_code
            OR c.course_name LIKE :course_name
            OR g.assessment_name LIKE :assessment_name
    ";

    $keyword = '%' . $search . '%';

    $params = [
        ':student_id' => $keyword,
        ':first_name' => $keyword,
        ':last_name' => $keyword,
        ':course_code' => $keyword,
        ':course_name' => $keyword,
        ':assessment_name' => $keyword,
    ];
}

$sql .= " ORDER BY g.created_at DESC, g.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$grades = $stmt->fetchAll();

$totalGrades = count($grades);
$totalScore = 0;
$totalPercentage = 0;
$validPercentageCount = 0;

foreach ($grades as $grade) {
    $score = (float) $grade['score'];
    $maxScore = (float) $grade['max_score'];

    $totalScore += $score;

    if ($maxScore > 0) {
        $totalPercentage += ($score / $maxScore) * 100;
        $validPercentageCount++;
    }
}

$averagePercentage = $validPercentageCount > 0
    ? $totalPercentage / $validPercentageCount
    : 0;

$highScores = 0;
$lowScores = 0;

foreach ($grades as $grade) {
    $maxScore = (float) $grade['max_score'];

    if ($maxScore > 0) {
        $percentage = ((float) $grade['score'] / $maxScore) * 100;

        if ($percentage >= 80) {
            $highScores++;
        } elseif ($percentage < 50) {
            $lowScores++;
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<main class="main-content">

    <div class="grades-page">

        <!-- Hero -->
        <section class="grades-hero">
            <div class="grades-hero-content">
                <span class="grades-eyebrow">
                    <i class="fas fa-chart-line"></i>
                    ACADEMIC PERFORMANCE
                </span>

                <h1>Grades Management</h1>

                <p>
                    Record, review and manage student assessment results
                    with a clear overview of academic performance.
                </p>
            </div>

            <div class="grades-hero-action">
                <a href="<?= e(url('grades/create.php')) ?>" class="grades-add-btn">
                    <i class="fas fa-plus"></i>
                    Add New Grade
                </a>
            </div>
        </section>

        <!-- Statistics -->
        <section class="grades-stats">

            <div class="grade-stat-card">
                <div class="grade-stat-icon grade-blue">
                    <i class="fas fa-clipboard-list"></i>
                </div>
                <div>
                    <span>Total Grade Records</span>
                    <h2>
                        <?= $totalGrades ?>
                    </h2>
                    <small>Matching records</small>
                </div>
            </div>

            <div class="grade-stat-card">
                <div class="grade-stat-icon grade-purple">
                    <i class="fas fa-chart-pie"></i>
                </div>
                <div>
                    <span>Average Percentage</span>
                    <h2>
                        <?= number_format($averagePercentage, 1) ?>%
                    </h2>
                    <small>Based on displayed records</small>
                </div>
            </div>

            <div class="grade-stat-card">
                <div class="grade-stat-icon grade-green">
                    <i class="fas fa-award"></i>
                </div>
                <div>
                    <span>High Scores</span>
                    <h2>
                        <?= $highScores ?>
                    </h2>
                    <small>80% and above</small>
                </div>
            </div>

            <div class="grade-stat-card">
                <div class="grade-stat-icon grade-orange">
                    <i class="fas fa-exclamation-circle"></i>
                </div>
                <div>
                    <span>Below 50%</span>
                    <h2>
                        <?= $lowScores ?>
                    </h2>
                    <small>Records below 50%</small>
                </div>
            </div>

        </section>

        <!-- Grades Records -->
        <section class="grades-card">

            <div class="grades-card-header">
                <div>
                    <h2>Grade Records</h2>
                    <p>Review student scores and assessment details.</p>
                </div>

                <span class="grades-record-count">
                    <?= $totalGrades ?> Records
                </span>
            </div>

            <!-- Search -->
            <form method="GET" action="index.php" class="grades-toolbar">

                <div class="grades-search-box">
                    <i class="fas fa-search"></i>

                    <input type="search" name="search" placeholder="Search student, course or assessment..."
                        value="<?= e($search) ?>">

                    <?php if ($search !== ''): ?>
                        <a href="<?= e(url('grades/index.php')) ?>" class="grades-clear-search" title="Clear search">
                            <i class="fas fa-times"></i>
                        </a>
                    <?php endif; ?>
                </div>

                <button type="submit" class="grades-search-btn">
                    Search
                </button>

            </form>

            <!-- Table -->
            <div class="table-responsive">
                <table class="grades-table">

                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Student</th>
                            <th>Course</th>
                            <th>Assessment</th>
                            <th>Score</th>
                            <th>Percentage</th>
                            <th>Remarks</th>
                            <th>Action</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if (empty($grades)): ?>

                            <tr>
                                <td colspan="8">
                                    <div class="grades-empty-state">
                                        <div class="grades-empty-icon">
                                            <i class="fas fa-file-alt"></i>
                                        </div>

                                        <h3>No grade records found</h3>

                                        <p>
                                            <?= $search !== ''
                                                ? 'Try searching with a different keyword.'
                                                : 'Add a grade record to get started.' ?>
                                        </p>

                                        <?php if ($search === ''): ?>
                                            <a href="<?= e(url('grades/create.php')) ?>"
                                                class="grades-add-btn grades-empty-add">
                                                <i class="fas fa-plus"></i>
                                                Add New Grade
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>

                        <?php else: ?>

                            <?php foreach ($grades as $index => $grade): ?>

                                <?php
                                $score = (float) $grade['score'];
                                $maxScore = (float) $grade['max_score'];

                                $percentage = $maxScore > 0
                                    ? ($score / $maxScore) * 100
                                    : 0;

                                $percentage = max(0, min(100, $percentage));

                                $performanceClass = match (true) {
                                    $percentage >= 80 => 'grade-performance-high',
                                    $percentage >= 50 => 'grade-performance-medium',
                                    default => 'grade-performance-low',
                                };

                                $studentName = $grade['first_name'] . ' ' .
                                    $grade['last_name'];

                                $initials = strtoupper(
                                    substr($grade['first_name'], 0, 1) .
                                    substr($grade['last_name'], 0, 1)
                                );
                                ?>

                                <tr>
                                    <td class="grade-row-number">
                                        <?= $index + 1 ?>
                                    </td>

                                    <td>
                                        <div class="grade-student">
                                            <div class="grade-student-avatar">
                                                <?= e($initials) ?>
                                            </div>

                                            <div class="grade-student-info">
                                                <strong>
                                                    <?= e($studentName) ?>
                                                </strong>
                                                <span>
                                                    ID:
                                                    <?= e($grade['student_id']) ?>
                                                </span>
                                            </div>
                                        </div>
                                    </td>

                                    <td>
                                        <div class="grade-course-info">
                                            <strong>
                                                <?= e($grade['course_code']) ?>
                                            </strong>
                                            <span>
                                                <?= e($grade['course_name']) ?>
                                            </span>
                                        </div>
                                    </td>

                                    <td>
                                        <span class="grade-assessment">
                                            <i class="fas fa-file-signature"></i>
                                            <?= e($grade['assessment_name']) ?>
                                        </span>
                                    </td>

                                    <td>
                                        <strong class="grade-score">
                                            <?= number_format($score, 2) ?>
                                        </strong>
                                        <span class="grade-max-score">
                                            /
                                            <?= number_format($maxScore, 2) ?>
                                        </span>
                                    </td>

                                    <td>
                                        <div class="grade-percentage-cell">
                                            <div class="grade-percentage-label">
                                                <span class="grade-percentage <?= e($performanceClass) ?>">
                                                    <?= number_format($percentage, 1) ?>%
                                                </span>
                                            </div>

                                            <div class="grade-progress">
                                                <div class="grade-progress-bar <?= e($performanceClass) ?>"
                                                    style="width: <?= number_format($percentage, 2, '.', '') ?>%;"></div>
                                            </div>
                                        </div>
                                    </td>

                                    <td>
                                        <span class="grade-remarks">
                                            <?= e($grade['remarks'] ?: '—') ?>
                                        </span>
                                    </td>

                                    <td>
                                        <a href="<?= e(url('grades/edit.php?id=' . (int) $grade['id'])) ?>"
                                            class="grade-edit-btn" title="Edit grade">
                                            <i class="fas fa-pen"></i>
                                            Edit
                                        </a>
                                    </td>
                                </tr>

                            <?php endforeach; ?>

                        <?php endif; ?>

                    </tbody>
                </table>
            </div>

            <div class="grades-card-footer">
                <span>
                    Showing
                    <?= $totalGrades ?> grade record(s)
                </span>

                <span>
                    <i class="fas fa-shield-alt"></i>
                    Academic Records
                </span>
            </div>

        </section>

    </div>

</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
