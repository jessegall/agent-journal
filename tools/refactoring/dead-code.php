<?php

declare(strict_types=1);

/*
 * Lists the classes of app and the domains nothing reachable uses, following every class each file names from what
 * the framework or the journal reaches on its own; a test does not count. Commands are kept and listed apart when
 * nothing dispatches them: each gets an MCP tool or is removed. --delete removes the dead classes, never a command.
 */

require_once __DIR__.'/../../vendor/autoload.php';
require_once __DIR__.'/php-parse.php';

use PhpParser\Node;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\Namespace_;
use PhpParser\Node\Stmt\Use_;
use PhpParser\NodeFinder;

// The folders whose classes the framework or the journal finds by convention, never by name.
const ROOT_FOLDERS = '#/(Providers|Listeners|Console/Commands|Http/Controllers|Http/Middleware|Mcp/Tools|Mcp/Resources'
    .'|Mcp/Servers|States|Policies|Jobs|Events|Models|Http/Loaders|Http/Pages|Skills/Shipped)/#';

// A bus command and its handler: kept even when nothing dispatches it, and listed for a decision.
const COMMAND_FILE = '#/Commands/[^/]+/[^/]+(Command|Handler)\.php$#';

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

// A frontend type the Vue code names is used, though no PHP file names its class.
$frontendWords = frontendWordsIn($root);

foreach ($declared as $type => $file) {
    if (isset($frontendWords[substr((string) strrchr('\\'.$type, '\\'), 1)]) && str_contains((string) file_get_contents($file), '#[TypeScript')) {
        $reached[$type] = true;
    }
}

foreach (rootFiles($root) as $file) {
    foreach (namesIn(parsedOnce($file, (string) file_get_contents($file)), $finder) as $type) {
        $reached[$type] = true;
    }
}

$roots = array_keys($reached);
$commands = array_values(array_filter(
    array_keys($declared),
    fn (string $type) => preg_match(COMMAND_FILE, $declared[$type]) === 1,
));
$reachedWithoutCommands = reachedFrom($roots, $names, $declared);
$reached = reachedFrom([...$roots, ...$commands], $names, $declared);
$dead = array_values(array_filter(array_keys($declared), fn (string $type) => ! isset($reached[$type])));
$undispatched = array_values(array_filter(
    $commands,
    fn (string $type) => str_ends_with($type, 'Command') && ! isset($reachedWithoutCommands[$type]),
));
sort($dead);
sort($undispatched);

echo "Commands nothing dispatches (each gets an MCP tool or is removed):\n";

foreach ($undispatched as $type) {
    echo '  ', substr($declared[$type], strlen($root) + 1), "\n";
}

echo "\nDead classes:\n";

foreach ($dead as $type) {
    echo '  ', substr($declared[$type], strlen($root) + 1), "\n";

    if ($isDeleting) {
        unlink($declared[$type]);
    }
}

echo "\n", count($undispatched), ' commands nothing dispatches, ', count($dead),
$isDeleting ? " dead classes deleted\n" : " dead classes\n";

/**
 * @return list<string>
 */
function codeFiles(string $root): array
{
    return phpFilesUnder(["{$root}/app", ...glob("{$root}/domain/*/src", GLOB_ONLYDIR) ?: []]);
}

/**
 * Every word the hand-written Vue and TypeScript files hold, the generated types left out.
 *
 * @return array<string, true>
 */
function frontendWordsIn(string $root): array
{
    $words = [];
    $folders = [
        "{$root}/resources/js",
        ...glob("{$root}/domain/*/resources/js", GLOB_ONLYDIR) ?: [],
    ];

    foreach ($folders as $folder) {
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($folder, FilesystemIterator::SKIP_DOTS)) as $file) {
            $isGenerated = str_contains($file->getPathname(), '/generated/');

            if ($isGenerated || ! in_array($file->getExtension(), ['vue', 'ts'], true)) {
                continue;
            }

            preg_match_all('/[A-Z]\w+/', (string) file_get_contents($file->getPathname()), $found);
            $words += array_fill_keys($found[0], true);
        }
    }

    return $words;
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

    array_push($names, ...docCommentNamesIn($statements, $finder));

    return array_values(array_unique($names));
}

/**
 * The classes doc comments name, such as list<Word>, resolved through the file's imports or its own namespace.
 *
 * @param  array<Node>  $statements
 * @return list<string>
 */
function docCommentNamesIn(array $statements, NodeFinder $finder): array
{
    $namespace = $finder->findFirstInstanceOf($statements, Namespace_::class)?->name?->toString() ?? '';
    $imports = [];

    foreach ($finder->findInstanceOf($statements, Use_::class) as $use) {
        foreach ($use->uses as $item) {
            $imports[$item->getAlias()->toString()] = $item->name->toString();
        }
    }

    $names = [];

    foreach ($finder->find($statements, fn (Node $node) => $node->getDocComment() !== null) as $node) {
        preg_match_all('/(?<![\\\\\w$])[A-Z]\w*/', $node->getDocComment()->getText(), $words);

        foreach ($words[0] as $word) {
            $names[] = $imports[$word] ?? "{$namespace}\\{$word}";
        }
    }

    return $names;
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
