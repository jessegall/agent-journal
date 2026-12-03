<?php

declare(strict_types=1);

/*
 * Lists every Spatie value class whose base does not match where its values go (a Resource stands for a model and
 * crosses the process edge, a Data crosses it otherwise, a Dto never does), and each Dto named as Data, as
 * DataExitsTest judges them. --apply switches each class's base and its import, and renames the Dtos with the mover.
 *
 *   php tools/refactoring/data-bases.php [--apply]
 */

require_once __DIR__.'/../../vendor/autoload.php';

use Tests\Architecture\Support\DataExits;

$root = dirname(__DIR__, 2);
$isApplying = in_array('--apply', $argv, true);
$folders = ["{$root}/app", ...glob("{$root}/domain/*/src", GLOB_ONLYDIR) ?: []];
$faults = DataExits::misbasedIn($folders);
$renames = [];

foreach ($faults as $fault) {
    echo $fault, "\n";

    if ($isApplying) {
        [$class, $change] = explode(': ', $fault);
        [$from, $to] = explode(' -> ', $change);

        if ($from === 'named Data') {
            $renames[] = "{$class} {$to} # a Dto is never named Data";

            continue;
        }

        switchBase(fileOf($class, $root), $from, $to);
    }
}

// The renames go through the mover once the bases are switched, so every reference follows.
if ($renames !== []) {
    $list = tempnam(sys_get_temp_dir(), 'data-renames');
    file_put_contents($list, implode("\n", $renames)."\n");
    passthru(PHP_BINARY.' '.escapeshellarg(__DIR__.'/move.php').' --list='.escapeshellarg($list));
}

echo count($faults), $isApplying ? " classes switched or renamed\n" : " classes to switch or rename\n";

function fileOf(string $class, string $root): string
{
    $parts = explode('\\', $class);

    return $parts[0] === 'App'
        ? "{$root}/app/".implode('/', array_slice($parts, 1)).'.php'
        : "{$root}/domain/{$parts[1]}/src/".implode('/', array_slice($parts, 2)).'.php';
}

/**
 * The class extends the other Spatie base: its import and its extends clause change, nothing else.
 */
function switchBase(string $file, string $from, string $to): void
{
    $code = (string) file_get_contents($file);
    $code = (string) preg_replace('/^use Spatie\\\\LaravelData\\\\'.$from.';$/m', "use Spatie\\LaravelData\\{$to};", $code);
    $code = (string) preg_replace('/(class \w+ extends )'.$from.'\b/', '${1}'.$to, $code);
    file_put_contents($file, $code);
}
