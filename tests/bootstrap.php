<?php

declare(strict_types=1);
use Tests\Support\LeftPrograms\LeftPrograms;
use Tests\Support\Storage\TestStorage;

/*
 * The tests run only inside the project's Docker containers, against their Postgres and Redis; on the host they would
 * reach other services or none, so a run outside Docker stops here with the command to use instead.
 */
if (! file_exists('/.dockerenv')) {
    fwrite(STDERR, "The tests run only inside Docker: docker compose -p agent-journal-6 exec -T queue composer test\n");

    exit(1);
}

require __DIR__.'/../vendor/autoload.php';

TestStorage::useSystemFolder();

// A run removes the kept trees, scan caches and leftover files no run touched for a while, at most every six hours.
TestStorage::pruneWhenDue(dirname(__DIR__));

// What a test starts carries a mark of this run, so what is left of it can be ended.
LeftPrograms::mark();
