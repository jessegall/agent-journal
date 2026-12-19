<?php

declare(strict_types=1);

use Tests\Support\ScreenWalk\ScreenReport;

/*
 * Walks the screens of the installer and of the journal command, and prints which screens the walks reached.
 *
 *   composer test:screens
 */
require dirname(__DIR__, 2).'/vendor/autoload.php';

ScreenReport::clear();

passthru('php '.escapeshellarg(__DIR__.'/run-tests.php').' --processes=4 --functional tests/Screens', $exitCode);

echo "\n", ScreenReport::print();

exit($exitCode);
