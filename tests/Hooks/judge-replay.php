<?php

declare(strict_types=1);

/*
 * Holds a play against the counts of the last release, or changes the file that keeps them:
 *   php judge-replay.php judge <base file> <recording> <report> [<report of the version before>] [--failed=<what>]
 *   php judge-replay.php base <base file> <recording> <report> [<more reports of the same version>]
 *   php judge-replay.php accept <base file> <file of the last play> <kind> <why>
 * It ends with 1 when the play fails.
 */

use Tests\Hooks\Counting\HeldCounts;
use Tests\Hooks\Counting\ReplayBase;
use Tests\Hooks\Counting\ReplayVerdict;

require dirname(__DIR__, 2).'/vendor/autoload.php';

$read = static fn (string $file): array => json_decode((string) file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);

$failures = [];
$words = [];

foreach (array_slice($_SERVER['argv'], 1) as $word) {
    if (str_starts_with($word, '--failed=')) {
        $failures[] = substr($word, strlen('--failed='));
    } else {
        $words[] = $word;
    }
}

[$does, $file] = $words;

$base = new ReplayBase(is_file($file) ? $read($file) : []);

if ($does === 'judge') {
    [, , $recording, $report] = $words;
    $earlier = isset($words[4]) ? $read($words[4]) : [];
    $counts = $base->countsOf($recording) ?? ($earlier === [] ? null : HeldCounts::of($earlier));
    $verdict = new ReplayVerdict($read($report), $counts, $earlier, $failures);

    echo implode(PHP_EOL, $verdict->lines()), PHP_EOL;

    exit($verdict->passed() ? 0 : 1);
}

if ($does === 'base') {
    $changed = $base->withPlays($words[2], array_map($read, array_slice($words, 3)));
} else {
    [, , $last, $kind, $why] = $words;
    $play = $read($last);
    $changed = $base->withAccepted($play['recording'], $play, $kind, $why);
}

file_put_contents($file, json_encode($changed->recordings, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES).PHP_EOL);

echo "Written: {$file}", PHP_EOL;
