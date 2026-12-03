<?php

declare(strict_types=1);

/*
 * Lists every Spatie value class whose base does not match where its values go (a Resource stands for a model and
 * crosses the process edge, a Data crosses it otherwise, a Dto never does), and each Dto named as Data, as
 * DataExitsTest judges them. --apply switches each class's base and its import, then moves each class of a Data,
 * Dtos or Resources folder into the folder of its base with the mover, a Dto dropping its Data suffix.
 *
 *   php tools/refactoring/data-bases.php [--moves|--apply]
 *       lists the classes to switch; --moves prints the move.php lines to review; --apply does both.
 */

require_once __DIR__.'/../../vendor/autoload.php';

use Tests\Architecture\Support\DataExits;

// The kind folder of each base inside a subject.
const FOLDERS = [
    'Data' => 'Data',
    'Dto' => 'Dtos',
    'Resource' => 'Resources',
];

$root = dirname(__DIR__, 2);
$isApplying = in_array('--apply', $argv, true);
$isListingMoves = in_array('--moves', $argv, true);
$folders = [
    "{$root}/app",
    ...glob("{$root}/domain/*/src", GLOB_ONLYDIR) ?: [],
];
$faults = DataExits::misbasedIn($folders);

$moves = [];
$takenNames = takenNamesIn($folders);

foreach (DataExits::basesIn($folders) as $class => $bases) {
    $target = homeOf($class, $bases['needed'], $takenNames);

    if ($target !== $class) {
        $moves[] = "{$class} {$target} # a {$bases['needed']} lives in its subject's ".FOLDERS[$bases['needed']].' folder';
    }

    if ($isApplying && $bases['needed'] !== $bases['base']) {
        switchBase(fileOf($class, $root), $bases['base'], $bases['needed']);
    }
}

$moves = withoutClashingNames($moves);

echo implode("\n", $isListingMoves ? $moves : $faults), "\n";

if ($isApplying) {
    // The moves go through the mover once the bases are switched, so every reference follows.
    if ($moves !== []) {
        $list = (string) tempnam(sys_get_temp_dir(), 'data-moves');
        file_put_contents($list, implode("\n", $moves)."\n");
        passthru(PHP_BINARY.' '.escapeshellarg(__DIR__.'/move.php').' --list='.escapeshellarg($list));
    }
}

echo count($faults), $isApplying ? " classes switched or renamed\n" : " classes to switch or rename\n";

/**
 * The moves with each class keeping its own name where dropping a Data suffix would give two classes one name, such
 * as AssignedPlanList and AssignedPlanListData.
 *
 * @param  list<string>  $moves
 * @return list<string>
 */
function withoutClashingNames(array $moves): array
{
    $targets = array_count_values(array_map(fn (string $move) => explode(' ', $move)[1], $moves));

    return array_map(function (string $move) use ($targets): string {
        [$class, $target] = explode(' ', $move);

        if ($targets[$target] < 2) {
            return $move;
        }

        $kept = substr($target, 0, (int) strrpos($target, '\\') + 1).substr((string) strrchr('\\'.$class, '\\'), 1);

        return str_replace(" {$target} ", " {$kept} ", $move);
    }, $moves);
}

/**
 * Where the class belongs for the base it needs: a class in a Data, Dtos or Resources folder moves to the folder of
 * its base, and a Dto drops a Data suffix unless another class of the project already has that name; any other class
 * stays where it is.
 *
 * @param  array<string, true>  $takenNames
 */
function homeOf(string $class, string $needed, array $takenNames): string
{
    $parts = explode('\\', $class);
    $folderAt = array_key_last(array_filter($parts, fn (string $part) => in_array($part, FOLDERS, true)));

    if ($folderAt === null) {
        return $class;
    }

    $parts[$folderAt] = FOLDERS[$needed];
    $last = array_key_last($parts);
    $shorter = substr($parts[$last], 0, -4);
    $dropsSuffix = $needed === 'Dto' && str_ends_with($parts[$last], 'Data') && ! isset($takenNames[$shorter]);
    $parts[$last] = $dropsSuffix ? $shorter : $parts[$last];

    return implode('\\', $parts);
}

/**
 * The short name of every PHP class file under the folders.
 *
 * @param  list<string>  $folders
 * @return array<string, true>
 */
function takenNamesIn(array $folders): array
{
    $names = [];

    foreach ($folders as $folder) {
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($folder, FilesystemIterator::SKIP_DOTS)) as $file) {
            if ($file->getExtension() === 'php') {
                $names[$file->getBasename('.php')] = true;
            }
        }
    }

    return $names;
}

function fileOf(string $class, string $root): string
{
    $parts = explode('\\', $class);

    if ($parts[0] === 'App') {
        return "{$root}/app/".implode('/', array_slice($parts, 1)).'.php';
    }

    return "{$root}/domain/{$parts[1]}/src/".implode('/', array_slice($parts, 2)).'.php';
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
