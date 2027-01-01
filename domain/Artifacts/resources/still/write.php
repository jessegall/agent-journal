<?php

declare(strict_types=1);

use Domain\Artifacts\Still\ScreenRun;
use Domain\Artifacts\Still\ScreenShell;

/**
 * Writes the screen of the number given, from /in to /out.
 */
require __DIR__.'/autoload.php';

$number = (int) $argv[1];
$deadline = (int) getenv('DEADLINE');

if ($deadline > 0 && time() >= $deadline) {
    file_put_contents("/out/{$number}.json", json_encode(['reason' => 'took_too_long'], JSON_THROW_ON_ERROR));

    exit;
}

$shell = new ScreenShell((string) file_get_contents(__DIR__.'/shell.html'));
$page = new ScreenRun($shell)->run(static fn (string $file): string => (string) file_get_contents('/in/'.$file), $number);

foreach ($page->files as $file) {
    file_put_contents("/out/{$number}.html", $file);
}

file_put_contents("/out/{$number}.json", $page->report);
