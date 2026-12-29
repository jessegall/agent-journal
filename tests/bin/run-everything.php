<?php

declare(strict_types=1);

use Tests\Everything\Calls\FaultSummary;

/*
 * Calls every page, every address that changes something, every action and every tool in a journal full of records, and
 * prints how many calls were made and each fault once, with what it happened to. The first run fills the database.
 *
 *   composer test:everything
 *   composer test:everything -- --processes=4
 *   composer test:everything -- --filter=tasks
 */
require dirname(__DIR__, 2).'/vendor/autoload.php';

$report = (string) tempnam(sys_get_temp_dir(), 'everything');
$arguments = array_map(escapeshellarg(...), array_slice($_SERVER['argv'] ?? [], 1));

putenv(FaultSummary::FILE."={$report}");

$command = ['php', escapeshellarg(__DIR__.'/run-tests.php'), '--functional', ...$arguments, 'tests/Everything'];

passthru(implode(' ', $command), $exitCode);

echo FaultSummary::textFrom($report);

@unlink($report);

exit($exitCode);
