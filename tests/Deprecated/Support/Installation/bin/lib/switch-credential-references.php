<?php

declare(strict_types=1);

$transaction = stream_get_contents(STDIN);

if (! isset($argv[1])
    || preg_match_all("/convert_from\\(decode\\('([0-9a-f]+)', 'hex'\\), 'UTF8'\\)::jsonb/", $transaction, $matches) !== 2) {
    exit(1);
}

$accounts = file($argv[1], FILE_IGNORE_NEW_LINES);

if ($accounts === false) {
    exit(1);
}

$original = json_decode((string) hex2bin($matches[1][0]), true, flags: JSON_THROW_ON_ERROR);
$replacement = json_decode((string) hex2bin($matches[1][1]), true, flags: JSON_THROW_ON_ERROR);
$observed = array_map(fn (string $account) => json_decode($account, true, flags: JSON_THROW_ON_ERROR), $accounts);

if ($observed === $replacement) {
    exit(0);
}

if ($observed !== $original || ! is_array($replacement)) {
    exit(1);
}

foreach ($replacement as $account) {
    $references[] = json_encode($account, JSON_THROW_ON_ERROR);
}

file_put_contents($argv[1], implode("\n", $references ?? [])."\n");
