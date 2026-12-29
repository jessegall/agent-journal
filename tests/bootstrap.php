<?php

declare(strict_types=1);
use Tests\Support\LeftPrograms\LeftPrograms;
use Tests\Support\Storage\TestStorage;
use Tests\Support\Subjects\TestSubjectGuard;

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

// Two test classes with one subject, or a feature test without one, stop the run before its first test.
try {
    $extension = getenv('JOURNAL_EXTENSION_PATH');
    $isExtension = is_string($extension) && $extension !== '';
    $root = $isExtension ? $extension : dirname(__DIR__);

    new TestSubjectGuard($root)->verify($isExtension);
} catch (RuntimeException $refused) {
    fwrite(STDERR, $refused->getMessage().PHP_EOL);

    exit(1);
}

// What a test starts carries a mark of this run, so what is left of it can be ended.
LeftPrograms::mark();
