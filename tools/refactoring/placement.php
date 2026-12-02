<?php

declare(strict_types=1);

/*
 * Lists the free classes of app (Data, Support helpers, exceptions, lookups) that live away from where their users
 * meet: a class used by one subject alone belongs in that subject. --list prints move.php lines. --folders lists the
 * top folders that own no model: one most subjects use is a helper for Support, one only one subject uses joins it.
 *
 *   php tools/refactoring/placement.php [--list|--folders] [<root>]
 */

require_once __DIR__.'/../../vendor/autoload.php';
require_once __DIR__.'/php-parse.php';

use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\Enum_;
use PhpParser\Node\Stmt\Interface_;
use PhpParser\Node\Stmt\Namespace_;
use PhpParser\Node\Stmt\Use_;
use PhpParser\NodeFinder;

const FREE_KINDS = [
    'Data',
    'Support',
    'Exceptions',
    'Lookups',
];

// Ways in and wiring use a subject's classes without owning them.
const NO_SUBJECTS = [
    '',
    'Http',
    'Providers',
    'Console',
    'Support',
    'Api',
];

// A folder this many subjects use serves them all.
const HELPER_USER_MINIMUM = 4;

$isListing = in_array('--list', $argv, true);
$isListingFolders = in_array('--folders', $argv, true);
$root = array_values(array_filter(array_slice($argv, 1), fn (string $argument) => ! str_starts_with($argument, '--')))[0]
    ?? dirname(__DIR__, 2);

$finder = new NodeFinder();
$declared = [];
$users = [];
$texts = [];

foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator("{$root}/app")) as $file) {
    if ($file->getExtension() !== 'php') {
        continue;
    }

    $text = (string) file_get_contents($file->getPathname());
    $texts[$file->getPathname()] = $text;

    foreach ($finder->findInstanceOf(parsedOnce($file->getPathname(), $text), Namespace_::class) as $namespace) {
        $namespaceName = $namespace->name?->toString() ?? '';

        foreach ($finder->find($namespace->stmts, fn ($node) => $node instanceof Class_ || $node instanceof Interface_ || $node instanceof Enum_) as $type) {
            if ($type->name !== null) {
                $declared["{$namespaceName}\\{$type->name}"] = true;
            }
        }

        foreach ($finder->findInstanceOf($namespace->stmts, Use_::class) as $use) {
            foreach ($use->uses as $imported) {
                $users[$imported->name->toString()][] = $namespaceName;
            }
        }
    }
}

if ($isListingFolders) {
    echo implode("\n", folderFindings(array_keys($declared), $users, $root)), "\n";
    exit(0);
}

$faults = [];

foreach (array_keys($declared) as $class) {
    $parts = explode('\\', $class);
    $isFree = count($parts) > 3 && array_intersect(array_slice($parts, 1, -1), FREE_KINDS) !== [];
    $subjects = array_values(array_diff(array_unique(array_map(
        fn (string $namespace) => explode('\\', $namespace)[1] ?? '',
        $users[$class] ?? [],
    )), NO_SUBJECTS));

    if (! $isFree || count($subjects) !== 1 || $subjects[0] === $parts[1] || isUsedInItsSubject($class, $texts, $root)) {
        continue;
    }

    // A class leaving Support goes into the subject's own kind folder, such as Exceptions or Data.
    $home = array_slice($parts, 2);
    $kindAt = array_key_first(array_filter($home, fn (string $part) => in_array($part, [
        'Data',
        'Exceptions',
        'Lookups',
    ], true)));
    $home = $parts[1] === 'Support' && $kindAt !== null ? array_slice($home, $kindAt) : $home;
    $target = implode('\\', ['App', $subjects[0], ...$home]);
    $faults[] = $isListing ? "{$class} {$target} # used by {$subjects[0]} alone" : "{$class} is used by {$subjects[0]} alone: move it to {$target}";
}

sort($faults);
echo implode("\n", $faults), $faults === [] ? '' : "\n";
exit($faults === [] || $isListing ? 0 : 1);

/**
 * Whether a file of the class's own subject, other than its own, names it: a class of the same subject needs no import.
 *
 * @param  array<string, string>  $texts
 */
function isUsedInItsSubject(string $class, array $texts, string $root): bool
{
    $parts = explode('\\', $class);
    $folder = "{$root}/app/{$parts[1]}/";
    $own = $root.'/app/'.implode('/', array_slice($parts, 1)).'.php';
    $word = '/\\b'.preg_quote(end($parts), '/').'\\b/';

    foreach ($texts as $path => $text) {
        if ($path !== $own && str_starts_with($path, $folder) && preg_match($word, $text) === 1) {
            return true;
        }
    }

    return false;
}

/**
 * Each top folder of app that owns no model, with what its users say it is: a helper many subjects use, or a part of
 * the one subject that uses it.
 *
 * @param  list<string>  $classes
 * @param  array<string, list<string>>  $users
 * @return list<string>
 */
function folderFindings(array $classes, array $users, string $root): array
{
    $usersOfFolder = [];

    foreach ($classes as $class) {
        $folder = explode('\\', $class)[1];

        foreach ($users[$class] ?? [] as $namespace) {
            $subject = explode('\\', $namespace)[1] ?? '';

            if ($subject !== $folder && ! in_array($subject, NO_SUBJECTS, true)) {
                $usersOfFolder[$folder][$subject] = true;
            }
        }
    }

    $findings = [];

    foreach ($usersOfFolder as $folder => $subjects) {
        if (in_array($folder, NO_SUBJECTS, true) || is_dir("{$root}/app/{$folder}/Models")) {
            continue;
        }

        $names = array_keys($subjects);

        if (count($names) >= HELPER_USER_MINIMUM) {
            $findings[] = "{$folder} owns no model and serves ".count($names).' subjects: a helper for App\\Support';
        } elseif (count($names) === 1) {
            $findings[] = "{$folder} owns no model and only {$names[0]} uses it: part of App\\{$names[0]}";
        }
    }

    sort($findings);

    return $findings;
}
