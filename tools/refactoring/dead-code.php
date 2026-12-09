<?php

declare(strict_types=1);

/*
 * Lists the classes of app and the domains nothing reachable uses, following every class each file names from what
 * the framework or the journal reaches on its own; a test does not count. Commands are kept and listed apart when
 * nothing dispatches them: each gets an MCP tool or is removed. --delete removes the dead classes, never a command.
 */

require_once __DIR__.'/../../vendor/autoload.php';
require_once __DIR__.'/php-parse.php';
require_once __DIR__.'/DeadCodeFileScan.php';
require_once __DIR__.'/DeadCodeTextScan.php';

use App\States\AgentState;
use App\Support\Reflection\Reflector;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use PhpParser\Node;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Namespace_;
use PhpParser\Node\Stmt\Use_;
use PhpParser\NodeFinder;
use Tests\Architecture\Support\FrontendLayout;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\ScanCache;

// The folders whose classes the framework or the journal finds by convention, never by name.
const ROOT_FOLDERS = '#/(Providers|Http/Controllers|Http/Middleware|Mcp/Tools|Mcp/Resources'
    .'|Mcp/Servers|States|Policies|Jobs|Models|Http/Loaders|Http/Pages|Skills/Shipped)/#';

// A bus command and its handler: kept even when nothing dispatches it, and listed for a decision.
const COMMAND_FILE = '#/Commands/[^/]+/[^/]+(Command|Handler)\.php$#';

// The files outside app and the domains that start the application: what they name is reached.
const ROOT_PATHS = [
    'routes',
    'config',
    'bootstrap',
    'database',
    'tools',
    'domain/*/routes',
    'domain/*/database',
];

const APPLICATION = [
    'app',
    'routes',
    'config',
    'resources',
    'bootstrap',
    'database',
];

const TESTS = ['tests'];

/**
 * The folders the check reads: the application's and the tests' PHP, and the code that may declare models.
 *
 * @return array{application: list<string>, tests: list<string>, code: list<string>}
 */
function testOnlyFolders(string $root): array
{
    $domains = array_map(
        fn (string $path) => substr($path, strlen($root) + 1),
        DomainFileReader::pathsMatching("{$root}/domain/*"),
    );
    $domainCode = array_map(fn (string $domain) => "{$domain}/src", $domains);
    $domainTests = array_map(fn (string $domain) => "{$domain}/tests", $domains);
    $domainDatabase = array_map(fn (string $domain) => "{$domain}/database", $domains);

    return [
        'application' => [
            ...APPLICATION,
            ...$domainCode,
            ...$domainDatabase,
        ],
        'tests' => [
            ...TESTS,
            ...$domainTests,
        ],
        'code' => [
            'app',
            ...$domainCode,
        ],
    ];
}

/**
 * Every name one file calls, names or reads as a member (after ->, ::, ?->) or writes as a quoted word.
 *
 * @param  list<Node>  $tree
 * @return list<string>
 */
function namedMembersIn(string $file, string $code, array $tree): array
{
    preg_match_all('/(?:->|::|\?->)(\w+)|[\'"](\w+)[\'"]/', $code, $matches);
    $names = array_filter([...$matches[1], ...$matches[2]], fn (string $name) => $name !== '');

    return array_values(array_unique($names));
}

/**
 * Whether a method is named among the names: by its own name, or a scope by the name it is called with.
 *
 * @param  array<string, true>  $names
 */
function isNamedAmong(array $names, string $method): bool
{
    $plain = (string) preg_replace('/^scope/', '', $method);

    return isset($names[$method]) || isset($names[lcfirst($plain)]);
}

/**
 * @return array{classes: array<string, string>, commands: array<string, string>, artisan: array<string, string>,
 *     testOnly: list<string>, frontend: list<string>, routes: array<string, string>, config: array<string, string>,
 *     settings: array<string, string>}
 */
function deadCodeOf(string $root): array
{
    $files = codeFiles($root);
    $tests = testOnlyFolders($root)['tests'];
    $testFolders = array_map(fn (string $folder) => "{$root}/{$folder}", $tests);
    $testFiles = DomainFileReader::in(array_values(array_filter($testFolders, is_dir(...))));
    $rootFiles = rootFiles($root);
    $scanned = ScanCache::findingsByFile(new DeadCodeFileScan(), [...$files, ...$rootFiles, ...$testFiles]);
    $frontendWords = frontendWordsIn($root);
    $wordsByFile = deadCodeReferences($root, [...$rootFiles, ...$testFiles, ...$files]);
    $readingGuide = $root.'/'.DeadCodeTextScan::READING_GUIDE;
    $declared = [];
    $names = [];
    $roots = [];
    $artisan = [];
    $listeners = [];

    foreach ($files as $file) {
        foreach ($scanned[$file] as $facts) {
            foreach ($facts['types'] as $type) {
                $declared[$type] = $file;
                $names[$type] = $facts['names'];
                $short = class_basename($type);
                $startsApplication = preg_match(ROOT_FOLDERS, $file) === 1 || str_ends_with($file, 'Domain.php');
                $hasFrontendType = isset($frontendWords[$short]) && $facts['isTypeScript'];
                $isNamedInGuide = isset($wordsByFile[$short][$readingGuide]);
                $signature = $facts['artisan'][$type] ?? '';

                if ($signature !== '' && ! array_any(
                    array_keys($wordsByFile[$signature] ?? []),
                    fn (string $reference) => $reference !== $file,
                )) {
                    $artisan[$file] = $signature;
                } elseif ($startsApplication || $hasFrontendType || $isNamedInGuide || $signature !== '') {
                    $roots[$type] = true;
                }
            }

            foreach ($facts['listeners'] as $event => $listener) {
                $listeners[$event][] = $listener;
            }
        }
    }

    foreach ($listeners as $event => $eventListeners) {
        $names[$event] = [
            ...$names[$event] ?? [],
            ...$eventListeners,
        ];
    }

    foreach ($rootFiles as $file) {
        foreach ($scanned[$file] as $facts) {
            $roots += array_fill_keys($facts['names'], true);
        }
    }

    $commands = array_filter($declared, fn (string $file) => preg_match(COMMAND_FILE, $file) === 1);
    $production = reachedFrom(array_keys($roots), $names, $declared);
    $retained = reachedFrom([...array_keys($roots), ...array_keys($commands)], $names, $declared);
    $commands = array_filter(
        array_diff_key($commands, $production),
        fn (string $type) => str_ends_with($type, 'Command'),
        ARRAY_FILTER_USE_KEY,
    );
    $dead = array_diff_key($declared, $retained);
    ksort($dead);
    ksort($commands);
    ksort($artisan);

    return [
        'classes' => $dead,
        'commands' => $commands,
        'artisan' => $artisan,
        'testOnly' => codeOnlyTestsUse($scanned, $testFiles, $files, $rootFiles, $retained, $dead),
        'frontend' => deadFrontendFiles($root, array_intersect_key($scanned, array_fill_keys([
            ...$files,
            ...$rootFiles,
        ], true))),
        'routes' => unusedRouteNames($scanned, $rootFiles, $wordsByFile),
        'config' => unreadConfigKeys($root, $scanned, $rootFiles, $wordsByFile),
        'settings' => unreadSettings($scanned, [...$files, ...$rootFiles]),
    ];
}

/**
 * @param  array<string, list<array{types: list<string>, names: list<string>, members: list<string>,
 *     declarations: list<array{int, string, string}>, isTypeScript: bool, artisan: array<string, string>,
 *     listeners: array<string, string>, routes: list<string>, config: list<string>, components: list<string>,
 *     settings: array<string, string>}>>  $scanned
 * @param  list<string>  $testFiles
 * @param  list<string>  $files
 * @param  list<string>  $rootFiles
 * @param  array<string, true>  $retained
 * @param  array<string, string>  $dead
 * @return list<string>
 */
function codeOnlyTestsUse(
    array $scanned,
    array $testFiles,
    array $files,
    array $rootFiles,
    array $retained,
    array $dead,
): array {
    $testTypes = [];
    $testMembers = [];
    $productionMembers = [];
    $findings = [];
    $productionTypes = [];

    foreach ($testFiles as $file) {
        foreach ($scanned[$file] as $facts) {
            $testTypes += array_fill_keys($facts['names'], true);
            $testMembers += array_fill_keys($facts['members'], true);
        }
    }

    $entries = array_fill_keys($rootFiles, true);

    foreach ([
        ...$files,
        ...$rootFiles,
    ] as $file) {
        foreach ($scanned[$file] as $facts) {
            if (isset($entries[$file]) || $facts['types'] === []
                || array_any($facts['types'], fn (string $type) => isset($retained[$type]))) {
                $productionMembers += array_fill_keys($facts['members'], true);

                foreach ($facts['names'] as $name) {
                    $productionTypes[$name] = [
                        ...$productionTypes[$name] ?? [],
                        ...$facts['types'],
                    ];
                }
            }
        }
    }

    foreach (array_intersect_key($dead, $testTypes) as $type => $file) {
        $findings[] = "{$file}:{$type}";
    }

    foreach (array_filter($files, isWrittenByHand(...)) as $file) {
        foreach ($scanned[$file] as $facts) {
            foreach ($facts['declarations'] as [$line, $owner, $member]) {
                if (($owner === '' || ! isset($dead[$owner]))
                    && ! isNamedAmong($productionMembers, $member) && isNamedAmong($testMembers, $member)
                    && ! frameworkCalls($owner, $member, $productionTypes[$owner] ?? [])) {
                    $symbol = $owner === '' ? $member : "{$owner}::{$member}";
                    $findings[] = "{$file}:{$line}:{$symbol}";
                }
            }
        }
    }

    sort($findings);

    return $findings;
}

/**
 * Whether the file was written by hand: a relation trait that tools/refactoring/relation-traits.php writes holds every read
 * of its relation, used or not, so its methods are never dead.
 */
function isWrittenByHand(string $file): bool
{
    return ! str_contains($file, '/Concerns/Api/');
}

/**
 * Whether the method is a relation of a model: tools/refactoring/relation-traits.php builds each model's relation API
 * from its relations, so a relation is used even when no code calls it by name.
 */
function isRelationOf(string $owner, string $method): bool
{
    if (! is_subclass_of($owner, Model::class) || ! method_exists($owner, $method)) {
        return false;
    }

    $type = Reflector::of($owner)->method($method)->returnType();

    return $type->isDefined() && Reflector::extendsType($type->get()->name(), Relation::class);
}

/** @param list<string> $users */
function frameworkCalls(string $owner, string $method, array $users): bool
{
    if ($owner === '') {
        return false;
    }

    if (isRelationOf($owner, $method)) {
        return true;
    }

    if (str_starts_with($method, 'on') && is_a($owner, AgentState::class, true)) {
        return true;
    }

    if (str_starts_with($method, 'broadcast') && is_a($owner, ShouldBroadcast::class, true)) {
        return true;
    }

    $type = Reflector::find($owner);

    if ($type->isEmpty()) {
        return false;
    }

    $class = $type->get();

    if ($class->isTrait()) {
        return traitMethodCalledByFramework($class->name(), $method, $users);
    }

    $parents = [...$class->interfaces()];
    $parent = $class->parent();

    while ($parent->isDefined()) {
        $base = $parent->get();
        $parents[] = $base;
        $parent = $base->parent();
    }

    return array_any($parents, function (Reflector $parent) use ($method): bool {
        $namespace = $parent->namespaceName();

        return ! str_starts_with($namespace, 'App') && ! str_starts_with($namespace, 'Domain')
            && $parent->hasMethod($method);
    });
}

/**
 * @param  class-string  $trait
 * @param  list<string>  $users
 */
function traitMethodCalledByFramework(string $trait, string $method, array $users): bool
{
    $traitName = class_basename($trait);
    $isModelHook = $method === 'boot'.$traitName || $method === 'initialize'.$traitName;
    $isBroadcastHook = str_starts_with($method, 'broadcast');

    if (! $isModelHook && ! $isBroadcastHook) {
        return false;
    }

    foreach ($users as $user) {
        if ($user !== $trait
            && is_a($user, $isModelHook ? Model::class : ShouldBroadcast::class, true)
            && Reflector::of($user)->uses($trait)) {
            return true;
        }
    }

    return false;
}

/**
 * @param  list<string>  $arguments
 */
function printDeadCode(string $root, array $arguments): void
{
    $findings = deadCodeOf($root);
    $labels = [
        'commands' => 'Commands nothing dispatches',
        'classes' => 'Dead classes',
        'artisan' => 'Unused artisan commands',
        'testOnly' => 'Code only tests use',
        'frontend' => 'Unused frontend files',
        'routes' => 'Unused named routes',
        'config' => 'Unread configuration keys',
        'settings' => 'Unread settings',
    ];

    foreach ($labels as $section => $label) {
        echo $label, ":\n";
        $paths = $findings[$section];

        foreach ($paths as $key => $path) {
            $label = is_string($key) ? "{$key} " : '';
            echo '  ', $label, str_replace($root.'/', '', $path), "\n";
        }

        echo count($paths), " findings\n\n";
    }

    if (in_array('--delete', $arguments, true)) {
        foreach (array_unique($findings['classes']) as $path) {
            unlink($path);
        }
    }
}

/**
 * @return list<string>
 */
function codeFiles(string $root): array
{
    return phpFilesUnder(["{$root}/app", ...DomainFileReader::foldersMatching("{$root}/domain/*/src")]);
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
        ...DomainFileReader::foldersMatching("{$root}/domain/*/resources/js"),
    ];

    foreach (array_filter($folders, is_dir(...)) as $folder) {
        foreach (DomainFileReader::filesUnder($folder) as $file) {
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
        array_push($folders, ...DomainFileReader::foldersMatching("{$root}/{$path}"));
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

    foreach (array_filter($folders, is_dir(...)) as $folder) {
        foreach (DomainFileReader::filesUnder($folder) as $file) {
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

/**
 * @param  list<string>  $php
 * @return array<string, array<string, true>>
 */
function deadCodeReferences(string $root, array $php): array
{
    $files = $php;
    $folders = [
        'scripts',
        '.docker',
        '.agents/skills',
        '.claude/skills',
        '.ai/guidelines',
        'docs',
        'resources/js',
        'resources/views',
    ];
    $paths = array_map(fn (string $folder) => "{$root}/{$folder}", $folders);

    foreach ([
        ...$paths,
        ...DomainFileReader::foldersMatching("{$root}/domain/*/resources/js"),
    ] as $path) {
        if (! is_dir($path)) {
            continue;
        }

        foreach (DomainFileReader::allIn($path) as $file) {
            if (! str_contains($file, '/generated/') && isDeadCodeReferenceFile($file)) {
                $files[] = $file;
            }
        }
    }

    $files = [
        ...$files,
        ...array_filter(DomainFileReader::pathsMatching("{$root}/*"), isDeadCodeReferenceFile(...)),
    ];
    $files = [
        ...$files,
        ...packageSourceFiles($root, $php),
    ];
    $references = [];

    foreach (ScanCache::findingsByFile(new DeadCodeTextScan(), array_values(array_unique($files))) as $file => $words) {
        foreach ($words as $word) {
            $references[$word][$file] = true;
        }
    }

    return $references;
}

/**
 * @param  list<string>  $php
 * @return list<string>
 */
function packageSourceFiles(string $root, array $php): array
{
    $packages = [];

    foreach ($php as $path) {
        if (dirname($path) !== "{$root}/config") {
            continue;
        }

        foreach (DomainFileReader::pathsMatching("{$root}/vendor/*/*/config/".basename($path)) as $config) {
            $packages[dirname($config, 2).'/src'] = true;
        }
    }

    return DomainFileReader::in(array_keys($packages));
}

function isDeadCodeReferenceFile(string $file): bool
{
    $name = basename($file);

    return $name === 'Dockerfile'
        || str_starts_with($name, 'Dockerfile.')
        || in_array(pathinfo($name, PATHINFO_EXTENSION), ['md', 'sh', 'php', 'ts', 'vue', 'yaml', 'yml', 'json'], true);
}

/**
 * @param  array<string, list<array<string, mixed>>>  $scanned
 * @param  list<string>  $paths
 * @param  array<string, array<string, true>>  $references
 * @return array<string, string>
 */
function unusedRouteNames(array $scanned, array $paths, array $references): array
{
    $unused = [];

    foreach ($paths as $path) {
        foreach ($scanned[$path] as $facts) {
            foreach ($facts['routes'] as $name) {
                if (array_diff_key($references[$name] ?? [], [$path => true]) === []) {
                    $unused[$name] = $path;
                }
            }
        }
    }

    return $unused;
}

/**
 * @param  array<string, list<array<string, mixed>>>  $scanned
 * @param  list<string>  $paths
 * @return array<string, string>
 */
function unreadSettings(array $scanned, array $paths): array
{
    $declarations = [];
    $references = [];
    $unread = [];

    foreach ($paths as $path) {
        foreach ($scanned[$path] as $facts) {
            foreach ($facts['settings'] as $setting => $field) {
                $declarations[$setting] = [
                    $field,
                    $path,
                ];
            }

            foreach ($facts['members'] as $member) {
                $references[$member][$path] = true;
            }
        }
    }

    foreach ($declarations as $setting => [$field, $path]) {
        if (array_diff_key($references[$field] ?? [], [$path => true]) === []) {
            $unread[$setting] = $path;
        }
    }

    return $unread;
}

/**
 * @param  array<string, list<array<string, mixed>>>  $scanned
 * @param  list<string>  $paths
 * @param  array<string, array<string, true>>  $references
 * @return array<string, string>
 */
function unreadConfigKeys(string $root, array $scanned, array $paths, array $references): array
{
    $unread = [];

    $config = array_filter($paths, fn (string $path) => str_contains($path, '/config/'));
    $defaults = [];

    foreach ($config as $path) {
        $packageFiles = DomainFileReader::pathsMatching("{$root}/vendor/*/*/config/".basename($path));

        foreach (ScanCache::findings(new DeadCodeFileScan(), $packageFiles) as $facts) {
            $defaults += array_fill_keys($facts['config'], true);
        }
    }

    $referenceNames = array_keys($references);

    foreach ($paths as $path) {
        foreach ($scanned[$path] as $facts) {
            foreach ($facts['config'] as $key) {
                $read = isset($defaults[$key]) || array_any($referenceNames, fn (
                    string $reference,
                ) => $reference === $key
                    || str_starts_with($reference, $key.'.') || str_starts_with($key, $reference.'.'));

                if (! $read) {
                    $unread[$key] = $path;
                }
            }
        }
    }

    return $unread;
}

/**
 * @param  array<string, list<array<string, mixed>>>  $scanned
 * @return list<string>
 */
function deadFrontendFiles(string $root, array $scanned): array
{
    if (! is_dir("{$root}/resources/js")) {
        return [];
    }

    $manifest = "{$root}/resources/js/generated/domain-roots.json";

    $registered = [];

    foreach ($scanned as $path => $scans) {
        $relative = substr($path, strlen($root) + 1);
        $owner = explode('/', $relative);
        $scripts = $owner[0] === 'domain'
            ? "domain/{$owner[1]}/resources/js"
            : 'resources/js';

        foreach ($scans as $facts) {
            foreach ($facts['components'] as $component) {
                $registered["{$scripts}/{$component}.vue"] = true;
            }
        }
    }

    if (is_file($manifest)) {
        return FrontendLayout::forProject($root)->unimportedFiles(array_keys($registered));
    }

    return new FrontendLayout($root, [], ['@/' => 'resources/js/'])->unimportedFiles(array_keys($registered));
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    printDeadCode(dirname(__DIR__, 2), array_values(array_filter(array_slice($_SERVER['argv'], 1), is_string(...))));
}
