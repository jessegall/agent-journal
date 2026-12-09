<?php

declare(strict_types=1);

use Tests\Support\ScanCache\DomainFileReader;

require_once dirname(__DIR__, 2).'/vendor/autoload.php';

/*
 * Lists each #[Load] relationship no handler run of the last test runs ever read, from the lines the tests wrote to
 * storage/framework/testing/load-usage. Run tests first; --clear empties the folder for a fresh count.
 */

const USAGE_FOLDER = __DIR__.'/../../storage/framework/testing/load-usage';

function main(array $arguments): void
{
    if (in_array('--clear', $arguments, true)) {
        clear_usage();

        return;
    }

    $usage = read_usage();
    $unread = array_keys(array_filter($usage, static fn (bool $isRead): bool => ! $isRead));
    sort($unread);

    foreach ($unread as $load) {
        echo $load, "\n";
    }

    fwrite(STDERR, count($usage).' loads seen, '.count($unread)." never read\n");
}

/**
 * @return array<string, bool> each load, by handler, parameter and relationship, and whether any run read it
 */
function read_usage(): array
{
    $usage = [];

    foreach (DomainFileReader::pathsMatching(USAGE_FOLDER.'/*.txt') as $file) {
        foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
            [$handler, $parameter, $relationship, $read] = explode("\t", $line);
            $load = "{$handler} \${$parameter} {$relationship}";
            $usage[$load] = ($usage[$load] ?? false) || $read === 'read';
        }
    }

    return $usage;
}

function clear_usage(): void
{
    foreach (DomainFileReader::pathsMatching(USAGE_FOLDER.'/*.txt') as $file) {
        unlink($file);
    }
}

main(array_slice($argv, 1));
