<?php

declare(strict_types=1);
use Tests\Support\LeftPrograms\LeftPrograms;
use Tests\Support\Storage\TestStorage;
use Tests\Support\TimeLimits\ProgramWarmUp;

/*
 * The tests run only inside the project's Docker containers, against their Postgres and Redis; on the host they would
 * reach other services or none, so a run outside Docker stops here with the command to use instead. The machine of a
 * check on GitHub has its own Postgres and Redis, and nothing else to reach.
 */
if (! file_exists('/.dockerenv') && getenv('GITHUB_ACTIONS') !== 'true') {
    fwrite(STDERR, "The tests run only inside Docker: docker compose -p agent-journal-6 exec -T queue composer test\n");

    exit(1);
}

require __DIR__.'/../vendor/autoload.php';

TestStorage::useSystemFolder();

// A run removes the kept trees, scan caches and leftover files no run touched for a while, at most every six hours.
TestStorage::pruneWhenDue(dirname(__DIR__));

// What a test starts carries a mark of this run, so what is left of it can be ended.
LeftPrograms::mark();

// The first test of a run would otherwise pay for the start of the program within its time limit.
$seconds = ProgramWarmUp::run(dirname(__DIR__));

// PHPUnit treats stderr from an isolated child as a test error.
if (! function_exists('__phpunit_run_isolated_test')) {
    fprintf(STDERR, "Started the program in %.2f s, before the first test.\n", $seconds);
}
