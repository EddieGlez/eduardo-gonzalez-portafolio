<?php

declare(strict_types=1);

require_once __DIR__ . '/current_answers.php';

function startAppSession(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params([
            'lifetime' => 1800,
            'path' => '/',
            'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }
}

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function normalizeAnswer(string $value): string
{
    $value = html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');

    if (function_exists('iconv')) {
        $converted = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value);
        if (is_string($converted)) {
            $value = $converted;
        }
    }

    $value = strtolower($value);
    $value = str_replace(['&', '/', '-'], [' and ', ' ', ' '], $value);
    $value = preg_replace('/[^a-z0-9\s\']/', ' ', $value) ?? $value;
    $value = preg_replace('/\s+/', ' ', $value) ?? $value;

    return trim($value);
}

function stemToken(string $token): string
{
    $replacements = [
        'british' => 'britain',
        'americans' => 'american',
        'citizens' => 'citizen',
        'people' => 'person',
        'freed' => 'free',
        'fought' => 'fight',
        'written' => 'write',
        'wrote' => 'write',
        'writes' => 'write',
        'signed' => 'sign',
        'signs' => 'sign',
        'vetoes' => 'veto',
        'advises' => 'advise',
        'declares' => 'declare',
        'states' => 'state',
        'laws' => 'law',
        'rights' => 'right',
        'taxes' => 'tax',
        'justices' => 'justice',
        'representatives' => 'representative',
        'senators' => 'senator',
        'colonies' => 'colony',
        'countries' => 'country',
        'freedoms' => 'freedom',
    ];

    if (isset($replacements[$token])) {
        return $replacements[$token];
    }

    if (strlen($token) > 5 && str_ends_with($token, 'ing')) {
        return substr($token, 0, -3);
    }
    if (strlen($token) > 4 && str_ends_with($token, 'ed')) {
        return substr($token, 0, -2);
    }
    if (strlen($token) > 4 && str_ends_with($token, 's') && !str_ends_with($token, 'ss')) {
        return substr($token, 0, -1);
    }

    return $token;
}

function significantTokens(string $value): array
{
    $stopWords = array_flip([
        'a', 'an', 'the', 'of', 'to', 'in', 'on', 'for', 'from', 'by', 'with',
        'and', 'or', 'is', 'are', 'was', 'were', 'be', 'been', 'being', 'it',
        'its', 'that', 'this', 'these', 'those', 'as', 'at', 'if', 'because',
        'so', 'do', 'does', 'did', 'has', 'have', 'had', 'one', 'u', 's',
    ]);

    $tokens = preg_split('/\s+/', normalizeAnswer($value)) ?: [];
    $result = [];

    foreach ($tokens as $token) {
        if ($token === '' || isset($stopWords[$token])) {
            continue;
        }
        $stemmed = stemToken($token);
        if (strlen($stemmed) >= 2) {
            $result[] = $stemmed;
        }
    }

    return array_values(array_unique($result));
}

function answerVariants(string $answer): array
{
    $variants = [normalizeAnswer($answer)];

    $withoutParentheses = preg_replace('/\([^)]*\)/', ' ', $answer);
    if (is_string($withoutParentheses)) {
        $variants[] = normalizeAnswer($withoutParentheses);
    }

    $withoutBrackets = preg_replace('/\[[^\]]*\]/', ' ', $answer);
    if (is_string($withoutBrackets)) {
        $variants[] = normalizeAnswer($withoutBrackets);
    }

    return array_values(array_unique(array_filter($variants)));
}

function matchesAnswerGroup(string $userAnswer, string $acceptedAnswer, ?int $minimumTokens = null): bool
{
    $user = normalizeAnswer($userAnswer);
    if ($user === '') {
        return false;
    }

    $userTokens = significantTokens($user);

    foreach (answerVariants($acceptedAnswer) as $variant) {
        $acceptedTokens = significantTokens($variant);
        $tokenCount = count($acceptedTokens);

        if (strlen($variant) >= 3 && str_contains($user, $variant)) {
            return true;
        }

        if (strlen($user) >= 3 && str_contains($variant, $user)) {
            $userTokenCount = count($userTokens);
            $substringMinimum = $minimumTokens ?? ($tokenCount === 1 ? 1 : 2);
            if ($userTokenCount >= $substringMinimum) {
                return true;
            }
        }

        if ($tokenCount === 0) {
            continue;
        }

        if ($minimumTokens !== null) {
            $needed = min($tokenCount, $minimumTokens);
        } elseif ($tokenCount === 1) {
            $needed = 1;
        } elseif ($tokenCount === 2) {
            $needed = 2;
        } elseif ($tokenCount === 3) {
            $needed = 2;
        } else {
            $needed = max(2, (int) ceil($tokenCount * 0.5));
        }

        $matched = count(array_intersect($acceptedTokens, $userTokens));
        if ($matched >= $needed) {
            return true;
        }
    }

    return false;
}

function isAnswerCorrect(string $userAnswer, array $question): bool
{
    $required = max(1, (int) ($question['required'] ?? 1));
    $minimumTokens = isset($question['min_tokens_per_answer'])
        ? (int) $question['min_tokens_per_answer']
        : null;

    $matchedGroups = 0;

    foreach ($question['answers'] as $acceptedAnswer) {
        if (matchesAnswerGroup($userAnswer, (string) $acceptedAnswer, $minimumTokens)) {
            $matchedGroups++;
        }
    }

    return $matchedGroups >= $required;
}

function resolvedQuestionBank(array $questions, array $currentAnswers): array
{
    foreach ($questions as $id => &$question) {
        if (!isset($question['dynamic_key'])) {
            continue;
        }

        $key = (string) $question['dynamic_key'];
        $answers = $currentAnswers[$key] ?? [];
        $question['answers'] = is_array($answers) ? array_values(array_unique($answers)) : [];
        $question['available'] = $question['answers'] !== [];
    }
    unset($question);

    return $questions;
}

function initializeQuiz(string $mode, array $profile): void
{
    $config = require dirname(__DIR__) . '/config.php';
    $questions = require dirname(__DIR__) . '/data/questions.php';
    $current = loadCurrentAnswers($config, $profile);
    $questions = resolvedQuestionBank($questions, $current['answers']);

    $specialMode = $mode === 'special';
    $pool = [];

    foreach ($questions as $id => $question) {
        if (($question['available'] ?? true) === false) {
            continue;
        }
        if ($specialMode && !($question['starred'] ?? false)) {
            continue;
        }
        $pool[] = (int) $id;
    }

    shuffle($pool);

    $questionLimit = $specialMode ? 10 : 20;
    $passTarget = $specialMode ? 6 : 12;
    $selected = array_slice($pool, 0, min($questionLimit, count($pool)));

    $_SESSION['quiz'] = [
        'mode' => $specialMode ? 'special' : 'standard',
        'question_ids' => $selected,
        'question_bank' => $questions,
        'current_index' => 0,
        'correct' => 0,
        'wrong' => 0,
        'pass_target' => $passTarget,
        'question_limit' => $questionLimit,
        'results' => [],
        'finished' => false,
        'passed' => false,
        'profile' => $profile,
        'current_answer_source' => $current['source'],
        'started_at' => time(),
        'csrf' => bin2hex(random_bytes(24)),
    ];
}

function currentQuestion(): ?array
{
    $quiz = $_SESSION['quiz'] ?? null;
    if (!is_array($quiz) || ($quiz['finished'] ?? false)) {
        return null;
    }

    $index = (int) ($quiz['current_index'] ?? 0);
    $ids = $quiz['question_ids'] ?? [];
    $id = $ids[$index] ?? null;

    if ($id === null) {
        return null;
    }

    return $quiz['question_bank'][$id] ?? null;
}

function processCurrentAnswer(string $userAnswer): void
{
    $question = currentQuestion();
    if ($question === null) {
        throw new RuntimeException('The current quiz question could not be loaded.');
    }

    $correct = isAnswerCorrect($userAnswer, $question);

    $_SESSION['quiz']['results'][] = [
        'question_id' => $question['id'],
        'question' => $question['question'],
        'user_answer' => trim($userAnswer),
        'accepted_answers' => $question['answers'],
        'correct' => $correct,
    ];

    if ($correct) {
        $_SESSION['quiz']['correct']++;
    } else {
        $_SESSION['quiz']['wrong']++;
    }

    $answered = count($_SESSION['quiz']['results']);
    $passTarget = (int) $_SESSION['quiz']['pass_target'];
    $limit = (int) $_SESSION['quiz']['question_limit'];
    $failureTarget = $limit - $passTarget + 1;

    if ($_SESSION['quiz']['correct'] >= $passTarget) {
        $_SESSION['quiz']['finished'] = true;
        $_SESSION['quiz']['passed'] = true;
        return;
    }

    if ($_SESSION['quiz']['wrong'] >= $failureTarget || $answered >= count($_SESSION['quiz']['question_ids'])) {
        $_SESSION['quiz']['finished'] = true;
        $_SESSION['quiz']['passed'] = false;
        return;
    }

    $_SESSION['quiz']['current_index']++;
}

function quizProgress(): array
{
    $quiz = $_SESSION['quiz'];
    $current = (int) $quiz['current_index'] + 1;
    $limit = count($quiz['question_ids']);

    return [
        'current' => $current,
        'limit' => $limit,
        'percent' => $limit > 0 ? min(100, ($current / $limit) * 100) : 0,
    ];
}
