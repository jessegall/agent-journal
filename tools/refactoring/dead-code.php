<?php

declare(strict_types=1);

/*
 * Lists the classes of app and the domains that nothing reachable uses: it starts from what the framework or the
 * journal reaches on its own, follows every class each file names, and prints what it never reached, so a cluster of
 * classes that only name each other shows too. --delete removes the listed files.
 *
 *   php tools/refactoring/dead-code.php [--delete]
 */

require_once __DIR__.'/../../vendor/autoload.php';
require_once __DIR__.'/php-parse.php';

use PhpParser\Node;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\NodeFinder;

// The folders whose classes the framework or the journal finds by convention, never by name.
const ROOT_FOLDERS = '#/(Providers|Listeners|Console/Commands|Http/Controllers|Http/Middleware|Mcp/Tools|Mcp/Resources'
    .'|Mcp/Servers|States|Policies|Jobs|Events|Models|Http/Loaders|Http/Pages)/#';

// The files outside app and the domains that start the application: what they name is reached.
const ROOT_PATHS = [
    'routes',
    'config',
    'bootstrap',
    'database',
    'domain/*/routes',
    'domain/*/database',
];

$root = dirname(__DIR__, 2);
$isDeleting = in_array('--delete', $argv, true);
$finder = new NodeFinder();
$declared = [];
$names = [];
$reached = [];

foreach (codeFiles($root) as $file) {
    $statements = parsedOnce($file, (string) file_get_contents($file));
    $types = array_values(array_filter(array_map(
        fn (ClassLike $type) => $type->namespacedName?->toString(),
        $finder->findInstanceOf($statements, ClassLike::class),
    )));
    $named = namesIn($statements, $finder);

    foreach ($types as $type) {
        $declared[$type] = $file;
        $names[$type] = $named;
    }

    $isRoot = preg_match(ROOT_FOLDERS, $file) === 1 || str_ends_with($file, 'Domain.php');

    if ($isRoot) {
        foreach ($types as $type) {
            $reached[$type] = true;
        }
    }
}

foreach (rootFiles($root) as $file) {
    foreach (namesIn(parsedOnce($file, (string) file_get_contents($file)), $finder) as $type) {
        $reached[$type] = true;
    }
}

$reached = reachedFrom(array_keys($reached), $names, $declared);
$dead = array_values(array_filter(array_keys($declared), fn (string $type) => ! isset($reached[$type])));
sort($dead);

foreach ($dead as $type) {
    echo substr($declared[$type], strlen($root) + 1), "\t", $type, "\n";

    if ($isDeleting) {
        unlink($declared[$type]);
    }
}

echo count($dead), $isDeleting ? " classes deleted\n" : " classes nothing reachable uses\n";

/**
 * @return list<string>
 */
function codeFiles(string $root): array
{
    return phpFilesUnder(["{$root}/app", ...glob("{$root}/domain/*/src", GLOB_ONLYDIR) ?: []]);
}

/**
 * @return list<string>
 */
function rootFiles(string $root): array
{
    $folders = [];

    foreach (ROOT_PATHS as $path) {
        array_push($folders, ...glob("{$root}/{$path}", GLOB_ONLYDIR) ?: []);
    }

    return phpFilesUnder($folders);
}

/**
 * @param  list<string>  $folders
 * @return list<string>
 */
function phpFilesUnder(array $folders): array
{
    $files = [];

    foreach ($folders as $folder) {
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($folder, FilesystemIterator::SKIP_DOTS)) as $file) {
            if ($file->getExtension() === 'php') {
                $files[] = $file->getPathname();
            }
        }
    }

    return $files;
}

/**
 * Every class a file names: imports, types, attributes, ::class and static calls, by full name.
 *
 * @param  array<Node>  $statements
 * @return list<string>
 */
function namesIn(array $statements, NodeFinder $finder): array
{
    $names = [];

    foreach ($finder->findInstanceOf($statements, Name::class) as $name) {
        $resolved = $name->getAttribute('resolvedName');
        $names[] = $resolved instanceof Name ? $resolved->toString() : $name->toString();
    }

    return array_values(array_unique($names));
}

/**
 * Every class reached from the roots, following what each class names; a bus command reaches its handler.
 *
 * @param  list<string>  $roots
 * @param  array<string, list<string>>  $names
 * @param  array<string, string>  $declared
 * @return array<string, true>
 */
function reachedFrom(array $roots, array $names, array $declared): array
{
    $reached = [];
    $pending = $roots;

    while ($pending !== []) {
        $type = array_pop($pending);

        if (isset($reached[$type])) {
            continue;
        }

        $reached[$type] = true;
        array_push($pending, ...($names[$type] ?? []));

        $handler = preg_replace('/Command$/', 'Handler', $type);

        if ($handler !== $type && isset($declared[(string) $handler])) {
            $pending[] = (string) $handler;
        }
    }

    return $reached;
}
