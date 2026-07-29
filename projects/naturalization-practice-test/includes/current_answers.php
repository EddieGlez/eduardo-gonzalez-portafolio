<?php

declare(strict_types=1);

/**
 * Load current officeholder answers.
 *
 * The function starts with verified fallback values, then uses a small
 * 24-hour cache and attempts to refresh the values from official websites.
 * If an official site is unavailable or changes its HTML, the fallback
 * values keep the quiz usable.
 */
function loadCurrentAnswers(array $config, array $profile = []): array
{
    $answers = $config['fallback_answers'];
    $cacheFile = dirname(__DIR__) . '/cache/current-answers.json';
    $cacheSeconds = max(1, (int) $config['cache_hours']) * 3600;
    $cached = readAnswerCache($cacheFile);

    if ($cached !== null) {
        $answers = mergeAnswerSets($answers, $cached['answers'] ?? []);
    }

    $cacheIsFresh = $cached !== null
        && isset($cached['updated_at'])
        && (time() - (int) $cached['updated_at']) < $cacheSeconds;

    $source = $cacheIsFresh ? 'cache' : 'fallback';

    if (!$cacheIsFresh) {
        $live = fetchOfficialAnswers($config, $profile);

        if ($live !== []) {
            $answers = mergeAnswerSets($answers, $live);
            writeAnswerCache($cacheFile, [
                'updated_at' => time(),
                'answers' => $live,
            ]);
            $source = 'live';
        } elseif ($cached !== null) {
            $source = 'stale-cache';
        }
    }

    $manualRepresentative = trim((string) ($profile['representative'] ?? ''));
    if ($manualRepresentative !== '') {
        $answers['representative'] = nameVariants($manualRepresentative);
    } elseif (($answers['representative'] ?? []) === []) {
        $zip = preg_replace('/\D/', '', (string) ($profile['zip_code'] ?? $config['default_zip_code']));
        if (strlen($zip) === 5) {
            $representative = fetchRepresentativeByZip($config, $zip);
            if ($representative !== null) {
                $answers['representative'] = nameVariants($representative);
            }
        }
    }

    $answers['state_capital'] = nameVariants((string) $config['state_capital']);

    return [
        'answers' => $answers,
        'source' => $source,
        'checked_at' => date(DATE_ATOM),
    ];
}

function fetchOfficialAnswers(array $config, array $profile): array
{
    $sources = $config['official_sources'];
    $live = [];

    $whiteHouse = fetchPageText($sources['white_house']);
    if ($whiteHouse === null) {
        return [];
    }

    if ($whiteHouse !== null) {
        $president = extractName($whiteHouse, [
            '/\bPresident\s+(?!of\b)([A-Z][A-Za-z.\'-]+(?:\s+[A-Z][A-Za-z.\'-]+){1,3})\b/',
        ]);
        $vicePresident = extractName($whiteHouse, [
            '/\bVice President\s+(?!of\b)([A-Z][A-Za-z.\'-]+(?:\s+[A-Z][A-Za-z.\'-]+){1,3})\b/',
        ]);

        if ($president !== null) {
            $live['president'] = nameVariants($president);
        }
        if ($vicePresident !== null) {
            $live['vice_president'] = nameVariants($vicePresident);
        }
    }

    $house = fetchPageText($sources['house_leadership']);
    if ($house !== null) {
        $speaker = extractName($house, [
            '/Speaker of the House.*?\bRep\.\s+([A-Z][A-Za-z.\'-]+(?:\s+[A-Z][A-Za-z.\'-]+){1,3})\b/i',
            '/Speaker of the House.*?\bSpeaker\s+([A-Z][A-Za-z.\'-]+(?:\s+[A-Z][A-Za-z.\'-]+){1,3})\b/i',
        ]);
        if ($speaker !== null) {
            $live['speaker'] = nameVariants($speaker);
        }
    }

    $court = fetchPageText($sources['supreme_court']);
    if ($court !== null) {
        $chiefJustice = extractName($court, [
            '/Chief Justice of the United States\s+([A-Z][A-Za-z.\',-]+(?:\s+[A-Z][A-Za-z.\',-]+){1,4})\b/i',
            '/\b([A-Z][A-Za-z.]+\s+[A-Z]\.\s+[A-Z][A-Za-z.]+(?:,\s*Jr\.)?),?\s+Chief Justice of the United States\b/i',
        ]);
        if ($chiefJustice !== null) {
            $live['chief_justice'] = nameVariants($chiefJustice);
        }
    }

    $senate = fetchPageText($sources['state_senators']);
    if ($senate !== null) {
        preg_match_all(
            '/\b([A-Z][A-Za-z.\'-]+(?:\s+[A-Z][A-Za-z.\'-]+){1,3})\s+\([DRI]\)\s+Hometown\b/',
            $senate,
            $matches
        );

        if (!empty($matches[1])) {
            $senators = [];
            foreach (array_slice(array_unique($matches[1]), 0, 2) as $name) {
                $senators = array_merge($senators, nameVariants($name));
            }
            $live['senators'] = array_values(array_unique($senators));
        }
    }

    $governorPage = fetchPageText($sources['state_governor']);
    if ($governorPage !== null) {
        $governor = extractName($governorPage, [
            '/\bGovernor\s+([A-Z][A-Za-z.\'-]+(?:\s+[A-Z][A-Za-z.\'-]+){1,3})\s+(?:and|invite|welcomes|Governor\'s)/',
        ]);
        if ($governor !== null) {
            $live['governor'] = nameVariants($governor);
        }
    }

    return $live;
}

function fetchRepresentativeByZip(array $config, string $zip): ?string
{
    $url = $config['official_sources']['representative_lookup'] . rawurlencode($zip);
    $text = fetchPageText($url);

    if ($text === null || stripos($text, 'overlaps multiple congressional districts') !== false) {
        return null;
    }

    return extractName($text, [
        '/The representative for this district is:\s*(?:Image\s*)?([A-Z][A-Za-z.\'-]+(?:\s+[A-Z][A-Za-z.\'-]+){1,3})\s+(?:Democrat|Republican|Independent)\b/i',
    ]);
}

function fetchPageText(string $url): ?string
{
    $body = null;

    if (function_exists('curl_init')) {
        $handle = curl_init($url);
        curl_setopt_array($handle, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_CONNECTTIMEOUT => 2,
            CURLOPT_TIMEOUT => 3,
            CURLOPT_USERAGENT => 'NaturalizationPracticeTest/1.0',
            CURLOPT_SSL_VERIFYPEER => true,
        ]);
        $result = curl_exec($handle);
        $status = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
        curl_close($handle);

        if (is_string($result) && $status >= 200 && $status < 400) {
            $body = $result;
        }
    }

    if ($body === null && filter_var(ini_get('allow_url_fopen'), FILTER_VALIDATE_BOOLEAN)) {
        $context = stream_context_create([
            'http' => [
                'timeout' => 3,
                'follow_location' => 1,
                'user_agent' => 'NaturalizationPracticeTest/1.0',
            ],
        ]);
        $result = @file_get_contents($url, false, $context);
        if (is_string($result)) {
            $body = $result;
        }
    }

    if ($body === null) {
        return null;
    }

    $text = html_entity_decode(strip_tags($body), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $text = preg_replace('/\s+/u', ' ', $text);

    return is_string($text) ? trim($text) : null;
}

function extractName(string $text, array $patterns): ?string
{
    foreach ($patterns as $pattern) {
        if (preg_match($pattern, $text, $match) === 1) {
            $name = trim($match[1], " \t\n\r\0\x0B,");
            if (substr_count($name, ' ') >= 1 && strlen($name) <= 60) {
                return $name;
            }
        }
    }

    return null;
}

function nameVariants(string $name): array
{
    $name = trim(preg_replace('/\s+/', ' ', $name) ?? $name);
    if ($name === '') {
        return [];
    }

    $variants = [$name];
    $plain = preg_replace('/\b(?:Rep|Sen|Governor|President|Vice President|Chief Justice)\.?\s+/i', '', $name);
    if (is_string($plain) && $plain !== $name) {
        $variants[] = trim($plain);
    }

    $parts = preg_split('/\s+/', preg_replace('/[,]/', '', $plain ?? $name));
    if (is_array($parts) && count($parts) >= 2) {
        $last = preg_replace('/[^A-Za-z\'-]/', '', (string) end($parts));
        if (is_string($last) && strlen($last) >= 3 && !in_array(strtolower($last), ['jr', 'sr'], true)) {
            $variants[] = $last;
        } elseif (count($parts) >= 3) {
            $last = preg_replace('/[^A-Za-z\'-]/', '', (string) $parts[count($parts) - 2]);
            if (is_string($last) && strlen($last) >= 3) {
                $variants[] = $last;
            }
        }
    }

    return array_values(array_unique(array_filter($variants)));
}

function mergeAnswerSets(array $base, array $updates): array
{
    foreach ($updates as $key => $values) {
        if (!is_array($values) || $values === []) {
            continue;
        }
        $base[$key] = array_values(array_unique(array_filter(array_map('strval', $values))));
    }

    return $base;
}

function readAnswerCache(string $cacheFile): ?array
{
    if (!is_file($cacheFile)) {
        return null;
    }

    $json = @file_get_contents($cacheFile);
    if (!is_string($json)) {
        return null;
    }

    $data = json_decode($json, true);
    return is_array($data) ? $data : null;
}

function writeAnswerCache(string $cacheFile, array $data): void
{
    $directory = dirname($cacheFile);
    if (!is_dir($directory)) {
        @mkdir($directory, 0755, true);
    }

    @file_put_contents(
        $cacheFile,
        json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES),
        LOCK_EX
    );
}
