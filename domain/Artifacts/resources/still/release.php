<?php

declare(strict_types=1);

use Domain\Artifacts\Release\ReleaseRun;
use Domain\Artifacts\Still\ScreenShell;

/**
 * Writes the public file of the number given, with its words, from /in to /out.
 */
require __DIR__.'/autoload.php';

$number = (int) $argv[1];
$shell = new ScreenShell((string) file_get_contents(__DIR__.'/shell.html'));
$page = new ReleaseRun($shell)->run(static fn (string $file): string => (string) file_get_contents('/in/'.$file), $number);
$names = ["/out/{$number}.html", "/out/{$number}.words"];

foreach ($page->files as $at => $file) {
    file_put_contents($names[$at], $file);
}

file_put_contents("/out/{$number}.json", $page->report);
