<?php

declare(strict_types=1);

/*
 * Lists each Spatie value class whose base does not match where its values go, as DataExitsTest judges them (rule
 * 150), and each Dto named as Data. --apply switches the bases, then moves each class into its subject's Data, Dtos
 * or Resources folder with the mover, a Dto dropping its Data suffix where the shorter name is free.
 *
 *   php tools/refactoring/data-bases.php [--moves|--apply]
 *       lists the classes to switch; --moves prints the move.php lines to review; --apply does both.
 */

require_once __DIR__.'/../../vendor/autoload.php';

use Tests\Architecture\Support\DataExitRule;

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
$faults = DataExitRule::wrongBaseIn($folders);

$moves = [];
$takenNames = takenNamesIn($folders);

foreach (DataExitRule::basesIn($folders) as $class => $bases) {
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
    $pieces = explode('\\', $class);
    $folderAt = array_key_last(array_filter($pieces, fn (string $piece) => in_array($piece, FOLDERS, true)));

    if ($folderAt === null) {
        return $class;
    }

    $pieces[$folderAt] = FOLDERS[$needed];
    $last = array_key_last($pieces);
    $shorter = substr($pieces[$last], 0, -4);
    $dropsSuffix = $needed === 'Dto' && str_ends_with($pieces[$last], 'Data') && ! isset($takenNames[$shorter]);
    $pieces[$last] = $dropsSuffix ? $shorter : $pieces[$last];

    return implode('\\', $pieces);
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
    $pieces = explode('\\', $class);

    if ($pieces[0] === 'App') {
        return "{$root}/app/".implode('/', array_slice($pieces, 1)).'.php';
    }

    return "{$root}/domain/{$pieces[1]}/src/".implode('/', array_slice($pieces, 2)).'.php';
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
