<?php

declare(strict_types=1);

use Domain\Artifacts\Still\PlayRun;
use Domain\Artifacts\Still\PlayShell;
use Domain\Artifacts\Still\ScreenMode;
use Domain\Artifacts\Still\ScreenShell;

/**
 * Writes the playing file of all screens of a public copy, from /in to /out.
 */
require __DIR__.'/autoload.php';

$still = new ScreenShell((string) file_get_contents(__DIR__.'/shell.html'));
$shell = new PlayShell(
    (string) file_get_contents(__DIR__.'/play-public.html'),
    (string) file_get_contents(__DIR__.'/play-public.js'),
);
$run = new PlayRun($still, $shell, ScreenMode::Published);
$page = $run->run(static fn (string $file): string => (string) file_get_contents('/in/'.$file));

foreach ($page->files as $file) {
    file_put_contents('/out/1.html', $file);
}

file_put_contents('/out/1.json', $page->report);
