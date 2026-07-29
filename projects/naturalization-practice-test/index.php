<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

startAppSession();

if (isset($_GET['new'])) {
    unset($_SESSION['quiz']);
}

$config = require __DIR__ . '/config.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Practice the official 2025 USCIS naturalization civics questions one question at a time.">
    <title><?= e($config['app_name']) ?></title>
    <link rel="stylesheet" href="assets/css/main.css">
</head>
<body>
<main class="card landing-card">
    <p class="eyebrow">2025 USCIS Civics Test</p>
    <h1>U.S. Naturalization Practice Test</h1>

    <p class="intro">
        Practice the official 128 civics questions one at a time. For the standard
        2025 test, a USCIS officer may ask up to 20 questions, and you must answer
        at least 12 correctly to pass.
    </p>

    <div class="instruction-box">
        <h2>How this practice test works</h2>
        <p>
            Type a short answer in your own words. The app checks for important
            words and phrases, so you do not have to match every answer word for word.
            The practice test ends when you pass, when passing is no longer possible,
            or when all selected questions have been answered.
        </p>
        <p>
            Questions about current officials are refreshed from official government
            websites when the hosting server allows it. Always verify current answers
            with USCIS before your interview.
        </p>
    </div>

    

    <form action="quiz.php" method="post" class="start-form">
        <fieldset>
            <legend>Choose a practice mode</legend>

            <label class="option">
                <input type="radio" name="mode" value="standard" checked>
                <span>
                    <strong>Standard 2025 test</strong>
                    <small>Up to 20 questions; 12 correct answers to pass.</small>
                </span>
            </label>

            <label class="option">
                <input type="radio" name="mode" value="special">
                <span>
                    <strong>65/20 special consideration</strong>
                    <small>10 starred questions; 6 correct answers to pass.</small>
                </span>
            </label>
        </fieldset>

        <div class="location-settings">
            <h2>Illinois-specific question</h2>
            <p>
                This version is configured for Illinois. To include the question about
                your U.S. representative, enter the representative's name or a ZIP code.
                If the official ZIP lookup returns more than one district, enter the name.
            </p>

            <div class="field-grid">
                <label>
                    U.S. representative's name <span>(optional)</span>
                    <input
                        type="text"
                        name="representative"
                        autocomplete="off"
                        placeholder="Example: Mike Quigley"
                    >
                </label>

                <label>
                    ZIP code <span>(optional)</span>
                    <input
                        type="text"
                        name="zip_code"
                        inputmode="numeric"
                        pattern="[0-9]{5}"
                        maxlength="5"
                        placeholder="5-digit ZIP"
                        value="<?= e((string) $config['default_zip_code']) ?>"
                    >
                </label>
            </div>
        </div>

        <img
        src="assets/img/citizenship.png"
        alt="American flag fingerprint"
        class="hero-image"
        width="300"
        height="225"
    >

        <button type="submit" name="start" value="1" class="button button-primary">
            Start Practice Test
        </button>
    </form>

    <p class="source-note">
        Study source:
        <a
            href="https://www.uscis.gov/sites/default/files/document/questions-and-answers/2025-Civics-Test-128-Questions-and-Answers.pdf"
            target="_blank"
            rel="noopener noreferrer"
        >USCIS 128 Civics Questions and Answers</a>.
        Check
        <a
            href="https://www.uscis.gov/citizenship/testupdates"
            target="_blank"
            rel="noopener noreferrer"
        >USCIS Civics Test Updates</a>
        before your interview.
    </p>
</main>
</body>
</html>
