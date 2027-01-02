<?php

declare(strict_types=1);

use Symfony\Component\Process\Process;
use Tests\Support\AffectedTests\RanTests;
use Tests\Support\Parallel\PhpTestShards;
use Tests\Support\Subjects\TestSubjectGuard;

$root = dirname(__DIR__, 2);
require $root.'/vendor/autoload.php';

/**
 * Runs a PHP command and leaves its progress visible.
 *
 * @param  list<string>  $arguments
 */
function runShardCommand(string $root, array $arguments, bool $outputOnError = false): int
{
    $process = new Process([PHP_BINARY, ...$arguments], $root, ['APP_ENV' => 'testing']);
    $process->setTimeout(null);

    return $process->run(static function (string $stream, string $text) use ($outputOnError): void {
        fwrite($outputOnError || $stream === Process::ERR ? STDERR : STDOUT, $text);
    });
}

$mode = $argv[1] ?? '';
$path = $argv[2] ?? '';

if ($mode === 'plan' && $path !== '') {
    new TestSubjectGuard($root)->verify();

    $inventory = $path.'/inventory.xml';
    $arguments = ['vendor/bin/phpunit', '--bootstrap=vendor/autoload.php', '--no-extensions', '--list-tests-xml='.$inventory];
    $exit = runShardCommand($root, $arguments, outputOnError: true);

    if ($exit !== 0) {
        exit($exit);
    }

    $times = [];

    foreach (array_slice($argv, 3) as $timingsFolder) {
        foreach (glob($timingsFolder.'/*.json') ?: [] as $report) {
            $times = array_replace($times, json_decode(file_get_contents($report), true, flags: JSON_THROW_ON_ERROR));
        }
    }

    $matrix = [];

    foreach (PhpTestShards::plan(PhpTestShards::inventory($inventory, $root), $times) as $index => $files) {
        if ($files === []) {
            continue;
        }

        $part = $index + 1;
        $matrix[] = $part;
        $count = count(array_merge([], ...array_values($files)));
        fprintf(STDERR, "PHP shard %d: %d tests in %d files.\n", $part, $count, count($files));
        file_put_contents("{$path}/{$part}.json", json_encode($files, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT));
    }

    unlink($inventory);
    echo 'parts='.json_encode($matrix, JSON_THROW_ON_ERROR).PHP_EOL;

    exit(0);
}

if ($mode === 'run' && $path !== '' && isset($argv[3])) {
    $files = json_decode(file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
    $expected = array_merge([], ...array_values($files));
    $report = $root.'/'.RanTests::REPORT;

    if (is_file($report)) {
        unlink($report);
    }

    $arguments = ['tests/bin/run-tests.php', '--processes=2', ...array_keys($files)];
    $exit = runShardCommand($root, $arguments);

    if ($exit !== 0) {
        exit($exit);
    }

    $times = PhpTestShards::timings($report, $expected, $root);
    file_put_contents($argv[3], json_encode($times, JSON_THROW_ON_ERROR));

    exit(0);
}

fwrite(STDERR, "Use php-test-shards.php plan <output folder> [timings folder] or run <shard.json> <timings.json>.\n");
exit(2);
