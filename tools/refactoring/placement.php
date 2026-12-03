<?php

declare(strict_types=1);

/*
 * Lists the free classes of app (Data, Support helpers, exceptions, repositories, queries) that live away from where their users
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
    'Repositories',
    'Queries',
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

// A folder with more loose classes than this is grouped.
const GROUP_FOLDER_MINIMUM = 8;

// A folder this many subjects use serves them all.
const HELPER_USER_MINIMUM = 4;

$isListing = in_array('--list', $argv, true);
$isListingFolders = in_array('--folders', $argv, true);
$isListingGroups = in_array('--groups', $argv, true);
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

if ($isListingGroups) {
    $lines = [];

    foreach ([
        "{$root}/app",
        ...(glob("{$root}/domain/*/src") ?: []),
    ] as $codeRoot) {
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($codeRoot, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::SELF_FIRST) as $folder) {
            if ($folder->isDir()) {
                array_push($lines, ...groupsIn($folder->getPathname(), $texts, $isListing, $root));
            }
        }

        array_push($lines, ...groupsIn($codeRoot, $texts, $isListing, $root));
    }

    echo implode("\n", $lines), $lines === [] ? '' : "\n";
    exit(0);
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
        'Repositories',
        'Queries',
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

/**
 * The groups of loose classes in a folder that use each other: every group of three or more, named by the first word
 * of its centre, the class the others use most; with $isListing, the move lines into that nested folder.
 *
 * @param  array<string, string>  $texts
 * @return list<string>
 */
function groupsIn(string $folder, array $texts, bool $isListing, string $root): array
{
    $loose = array_values(array_filter(glob("{$folder}/*.php") ?: [], fn (string $file) => isset($texts[$file])));

    $kindFolders = [
        'Contracts',
        'Data',
        'Enums',
        'Events',
        'Exceptions',
        'Models',
        'Listeners',
        'Commands',
        'Policies',
        'Jobs',
        'States',
        'Repositories',
        'Queries',
        'Resolvers',
        'Attributes',
        'Concerns',
        'Controllers',
        'Requests',
        'Middleware',
        'Pipes',
        'Tools',
    ];

    if (count($loose) <= GROUP_FOLDER_MINIMUM || in_array(basename($folder), $kindFolders, true)) {
        return [];
    }

    $names = array_map(fn (string $file) => basename($file, '.php'), $loose);
    $parents = array_combine($names, $names);
    $usedBy = array_fill_keys($names, 0);

    foreach ($loose as $index => $file) {
        foreach ($names as $other) {
            if ($other !== $names[$index] && preg_match('/\\b'.preg_quote($other, '/').'\\b/', $texts[$file]) === 1) {
                $usedBy[$other]++;
                $parents[rootOf($parents, $names[$index])] = rootOf($parents, $other);
            }
        }
    }

    $groups = [];

    foreach ($names as $name) {
        $groups[rootOf($parents, $name)][] = $name;
    }

    $lines = [];

    foreach ($groups as $members) {
        // A group that is most of the folder is the folder itself: nothing to nest.
        if (count($members) < 3 || count($members) > count($names) / 2) {
            continue;
        }

        usort($members, fn (string $one, string $two) => $usedBy[$two] <=> $usedBy[$one]);
        preg_match('/^[A-Z][a-z]+/', $members[0], $word);
        $relative = substr($folder, strlen($root) + 1);
        $namespace = namespaceOf($relative);

        foreach ($members as $member) {
            $lines[] = $isListing
                ? "{$namespace}\\{$member} {$namespace}\\{$word[0]}\\{$member} # a group of loose classes that use each other"
                : "{$relative}: {$word[0]}/ <- {$member}";
        }
    }

    return $lines;
}

/**
 * @param  array<string, string>  $parents
 */
function rootOf(array &$parents, string $name): string
{
    while ($parents[$name] !== $name) {
        $name = $parents[$name] = $parents[$parents[$name]];
    }

    return $name;
}

/**
 * The namespace of a folder of app or of a domain's src.
 */
function namespaceOf(string $relative): string
{
    if (str_starts_with($relative, 'app')) {
        return rtrim('App\\'.str_replace('/', '\\', substr($relative, 4)), '\\');
    }

    $parts = explode('/', $relative);

    return rtrim('Domain\\'.$parts[1].'\\'.implode('\\', array_slice($parts, 3)), '\\');
}
