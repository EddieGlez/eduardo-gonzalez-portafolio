<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

startAppSession();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['start'])) {
    $mode = ($_POST['mode'] ?? 'standard') === 'special' ? 'special' : 'standard';
    $representative = trim((string) ($_POST['representative'] ?? ''));
    $zip = preg_replace('/\D/', '', (string) ($_POST['zip_code'] ?? ''));

    initializeQuiz($mode, [
        'representative' => substr($representative, 0, 80),
        'zip_code' => substr($zip, 0, 5),
    ]);

    header('Location: quiz.php');
    exit;
}

if (!isset($_SESSION['quiz']) || !is_array($_SESSION['quiz'])) {
    header('Location: index.php');
    exit;
}

if (($_SESSION['quiz']['finished'] ?? false) === true) {
    header('Location: results.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_answer'])) {
    $csrf = (string) ($_POST['csrf'] ?? '');
    $expected = (string) ($_SESSION['quiz']['csrf'] ?? '');

    if ($expected === '' || !hash_equals($expected, $csrf)) {
        $error = 'Your session could not be verified. Please restart the test.';
    } else {
        $userAnswer = trim((string) ($_POST['answer'] ?? ''));

        if ($userAnswer === '') {
            $error = 'Please enter an answer before continuing.';
        } else {
            processCurrentAnswer($userAnswer);

            if (($_SESSION['quiz']['finished'] ?? false) === true) {
                header('Location: results.php');
                exit;
            }

            header('Location: quiz.php');
            exit;
        }
    }
}

$question = currentQuestion();
if ($question === null) {
    header('Location: index.php?new=1');
    exit;
}

$progress = quizProgress();
$config = require __DIR__ . '/config.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Question <?= e((string) $progress['current']) ?> | <?= e($config['app_name']) ?></title>
    <link rel="stylesheet" href="assets/css/main.css">
</head>
<body>
<main class="card quiz-card">
    <div class="quiz-header">
        <div>
            <p class="eyebrow">
                <?= $_SESSION['quiz']['mode'] === 'special' ? '65/20 Practice' : 'Standard Practice' ?>
            </p>
            <h1>U.S. Naturalization Practice Test</h1>
        </div>
        <a class="text-link" href="index.php?new=1">Exit test</a>
    </div>

    <div class="progress-row" aria-label="Quiz progress">
        <span>Question <?= e((string) $progress['current']) ?> of up to <?= e((string) $progress['limit']) ?></span>
        <span><?= e((string) $_SESSION['quiz']['correct']) ?> correct</span>
    </div>
    <div class="progress-track" aria-hidden="true">
        <span style="width: <?= e(number_format((float) $progress['percent'], 2, '.', '')) ?>%"></span>
    </div>

    <?php if ($error !== ''): ?>
        <div class="alert alert-error" role="alert"><?= e($error) ?></div>
    <?php endif; ?>

    <section class="question-panel">
        <p class="question-number">Question <?= e((string) $question['id']) ?> from the official list</p>
        <h2><?= e((string) $question['question']) ?></h2>

        <?php if (($question['required'] ?? 1) > 1): ?>
            <p class="answer-hint">
                Include at least <?= e((string) $question['required']) ?> different answers.
            </p>
        <?php endif; ?>

        <form method="post" action="quiz.php" class="answer-form">
            <input type="hidden" name="csrf" value="<?= e((string) $_SESSION['quiz']['csrf']) ?>">

            <label for="answer">Your answer</label>
            <textarea
                id="answer"
                name="answer"
                rows="4"
                required
                autofocus
                autocomplete="off"
                placeholder="Type your answer here"
            ><?= e((string) ($_POST['answer'] ?? '')) ?></textarea>

            <button type="submit" name="submit_answer" value="1" class="button button-primary">
                Submit Answer
            </button>
        </form>
    </section>

    <p class="quiet-note">
        The app checks for key words and phrases. Your answers will be reviewed at the end.
    </p>
</main>
</body>
</html>
