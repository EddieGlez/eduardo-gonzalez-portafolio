<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

startAppSession();

if (!isset($_SESSION['quiz']) || !is_array($_SESSION['quiz'])) {
    header('Location: index.php');
    exit;
}

if (($_SESSION['quiz']['finished'] ?? false) !== true) {
    header('Location: quiz.php');
    exit;
}

$quiz = $_SESSION['quiz'];
$results = is_array($quiz['results'] ?? null) ? $quiz['results'] : [];
$incorrect = array_values(array_filter(
    $results,
    static fn (array $result): bool => ($result['correct'] ?? false) !== true
));
$answered = count($results);
$correct = (int) ($quiz['correct'] ?? 0);
$passed = ($quiz['passed'] ?? false) === true;
$config = require __DIR__ . '/config.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Results | <?= e($config['app_name']) ?></title>
    <link rel="stylesheet" href="assets/css/main.css">
</head>
<body>
<main class="card results-card">
    <p class="eyebrow">Practice Test Results</p>
    <h1><?= $passed ? 'You passed!' : 'Keep studying' ?></h1>

    <div class="score-summary <?= $passed ? 'pass' : 'fail' ?>">
        <strong><?= e((string) $correct) ?></strong>
        <span>correct out of <?= e((string) $answered) ?> questions asked</span>
    </div>

    <p class="result-message">
        <?php if ($passed): ?>
            You reached the required
            <?= e((string) $quiz['pass_target']) ?> correct answers.
        <?php else: ?>
            You need <?= e((string) $quiz['pass_target']) ?> correct answers to pass this practice mode.
        <?php endif; ?>
    </p>

    <?php if ($incorrect !== []): ?>
        <section class="review-section">
            <h2>Review the questions you missed</h2>

            <?php foreach ($incorrect as $result): ?>
                <article class="review-item">
                    <h3><?= e((string) $result['question']) ?></h3>
                    <p><strong>Your answer:</strong> <?= e((string) $result['user_answer']) ?></p>
                    <div>
                        <strong>USCIS accepted answer<?= count($result['accepted_answers']) === 1 ? '' : 's' ?>:</strong>
                        <ul>
                            <?php foreach ($result['accepted_answers'] as $accepted): ?>
                                <li><?= e((string) $accepted) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </article>
            <?php endforeach; ?>
        </section>
    <?php else: ?>
        <div class="alert alert-success">Excellent work - you did not miss any questions.</div>
    <?php endif; ?>

    <div class="result-actions">
        <a href="index.php?new=1" class="button button-primary">Take Another Test</a>
        <a
            href="https://www.uscis.gov/citizenship/testupdates"
            target="_blank"
            rel="noopener noreferrer"
            class="button button-secondary"
        >Check Current Answers</a>
    </div>

    <p class="quiet-note">
        Current-officeholder data source used by this session:
        <?= e((string) ($quiz['current_answer_source'] ?? 'fallback')) ?>.
        Always verify current answers with USCIS before your interview.
    </p>
</main>
</body>
</html>
