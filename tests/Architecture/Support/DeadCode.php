<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Engine\Domains\DomainFolder;
use App\Engine\Reflection\Reflector;
use App\Engine\States\StateReceiver;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Str;
use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Validators\Domains\DeadCodeValidator;
use Tests\Support\ScanCache\DeprecatedFile;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\FolderFileIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Support\ScanCache\ScanCache;

/**
 * Finds the code nothing reachable uses, following every class each file names from what the framework or the journal
 * reaches on its own; a test does not count. A command nothing dispatches is listed apart: it gets an MCP tool or is
 * removed. DeadCodeValidator reads the PHP files; this class reads the rest and judges the facts across files.
 *
 * @phpstan-import-type DeadCodeFacts from DeadCodeValidator
 */
final class DeadCode
{
    /**
     * The folders whose classes the framework or the journal finds by convention, never by name.
     */
    private const string ROOT_FOLDERS = '#/(Providers|Http/Controllers|Http/Middleware|Mcp/Tools|Mcp/Resources'
        .'|Mcp/Servers|States|Policies|Jobs|Models|Http/Loaders|Http/Pages|Skills/Shipped)/#';

    /**
     * A bus command and its handler: kept even when nothing dispatches it, and listed for a decision.
     */
    private const string COMMAND_FILE = '#/Commands/[^/]+/[^/]+(Command|Handler)\.php$#';

    /**
     * The files outside app and the domains that start the application: what they name is reached.
     */
    private const array ROOT_PATHS = [
        'routes',
        'config',
        'bootstrap',
        'database',
        'tools',
        'domain/*/routes',
        'domain/*/database',
    ];

    /**
     * The non-PHP folders whose words may name a class, a route or a config key.
     */
    private const array REFERENCE_FOLDERS = [
        'scripts',
        '.docker',
        '.agents/skills',
        '.claude/skills',
        '.ai/guidelines',
        'docs',
        'resources/js',
        'resources/views',
    ];

    /**
     * The sections of the findings, each with the heading that lists it.
     */
    public const array LABELS = [
        'commands' => 'Commands nothing dispatches',
        'classes' => 'Dead classes',
        'artisan' => 'Unused artisan commands',
        'testOnly' => 'Code only tests use',
        'frontend' => 'Unused frontend files',
        'routes' => 'Unused named routes',
        'config' => 'Unread configuration keys',
        'settings' => 'Unread settings',
        'singleUser' => 'Classes one other class names, to look at',
    ];

    /**
     * The code of the example extension, the one user of the Apis that stands for the extensions of others.
     */
    private const string EXAMPLE_EXTENSION = 'tests/Fixtures/Packages/*/src';

    /**
     * Every file it reads beside the project's tests: the code with its generated files, the root folders, the example
     * extension, and each package's configuration of the same name as the project's.
     *
     * @return list<string>
     */
    public static function filesRead(string $root): array
    {
        $packageFiles = array_map(
            static fn (string $file): array => ParsedFile::filesMatching("{$root}/vendor/*/*/config/".basename($file)),
            DomainFileReader::pathsMatching("{$root}/config/*.php"),
        );

        return array_values(array_unique([
            ...self::codeFiles($root),
            ...self::rootFiles($root),
            ...self::exampleFiles($root),
            ...array_merge(...$packageFiles),
        ]));
    }

    /**
     * What the project under the root holds that nothing reaches.
     *
     * @param  string  $root
     * @return array{classes: array<string, string>, commands: array<string, string>, artisan: array<string, string>,
     *     testOnly: list<string>, frontend: list<string>, routes: array<string, string>, config: array<string, string>,
     *     settings: array<string, string>, singleUser: array<string, string>}
     */
    public static function of(string $root): array
    {
        $files = self::codeFiles($root);
        $testFolders = array_map(static fn (string $folder) => "{$root}/{$folder}", self::testFolders($root));
        $allTestFiles = array_merge(...array_map(FolderFileIndex::matching(?, ['*.php']), $testFolders));
        $testFiles = array_values(array_filter($allTestFiles, self::isCurrentCode(...)));
        $rootFiles = array_values(array_filter(self::rootFiles($root), self::isCurrentCode(...)));

        $exampleFiles = self::exampleFiles($root);
        $phpFiles = [...$files, ...$rootFiles, ...$testFiles, ...$exampleFiles];

        $scanned = CodeValidatorRegistry::findingsByFile(new DeadCodeValidator(), $phpFiles);
        $frontendWords = self::frontendWordsIn($root);
        $wordsByFile = self::referencesIn($root, [...$rootFiles, ...$testFiles, ...$files]);
        $declared = [];
        $names = [];
        $roots = [];
        $artisan = [];
        $listeners = [];
        $apis = [];

        foreach ($files as $file) {
            foreach ($scanned[$file] as $facts) {
                $apis += array_fill_keys($facts['apis'], true);

                foreach ($facts['types'] as $type) {
                    $declared[$type] = $file;

                    $names[$type] = $facts['names'];

                    $short = class_basename($type);
                    $isInRootFolder = preg_match(self::ROOT_FOLDERS, $file) === 1;
                    $startsApplication = $isInRootFolder || str_ends_with($file, 'Domain.php');
                    $hasFrontendType = isset($frontendWords[$short]) && $facts['isTypeScript'];
                    $signature = $facts['artisan'][$type] ?? '';

                    if ($signature !== '' && ! self::isReferencedOutside($wordsByFile, $signature, $file)) {
                        $artisan[$file] = $signature;
                    } elseif ($startsApplication || $hasFrontendType || $signature !== '') {
                        $roots[$type] = true;
                    }
                }

                foreach ($facts['listeners'] as $event => $listener) {
                    $listeners[$event][] = $listener;
                }
            }
        }

        foreach ($listeners as $event => $eventListeners) {
            $names[$event] = [...$names[$event] ?? [], ...$eventListeners];
        }

        foreach ($rootFiles as $file) {
            foreach ($scanned[$file] as $facts) {
                $roots += array_fill_keys($facts['names'], true);
            }
        }

        foreach ($exampleFiles as $file) {
            foreach ($scanned[$file] as $facts) {
                $roots += array_intersect_key(array_fill_keys($facts['names'], true), $apis);
            }
        }

        $commands = array_filter($declared, static fn (string $file) => preg_match(self::COMMAND_FILE, $file) === 1);
        $production = self::reachedFrom(array_keys($roots), $names, $declared);
        $retained = self::reachedFrom([...array_keys($roots), ...array_keys($commands)], $names, $declared);

        $commands = array_filter(
            array_diff_key($commands, $production),
            str_ends_with(?, 'Command'),
            ARRAY_FILTER_USE_KEY,
        );

        $dead = array_diff_key($declared, $retained);

        ksort($dead);
        ksort($commands);
        ksort($artisan);

        $codeScans = array_intersect_key($scanned, array_fill_keys([...$files, ...$rootFiles], true));

        return [
            'classes' => $dead,
            'commands' => $commands,
            'artisan' => $artisan,
            'testOnly' => self::codeOnlyTestsUse($scanned, $testFiles, $files, $rootFiles, $retained, $dead),
            'frontend' => self::deadFrontendFiles($root, $codeScans),
            'routes' => self::unusedRouteNames($scanned, $rootFiles, $wordsByFile),
            'config' => self::unreadConfigKeys($root, $scanned, $rootFiles, $wordsByFile),
            'settings' => self::unreadSettings($scanned, [...$files, ...$rootFiles]),
            'singleUser' => self::singleUserTypes(array_intersect_key($declared, $production), $names, $roots),
        ];
    }

    /**
     * Each reached class that one other reached class names, with that class. The framework may use it too, or the name
     * may stand in a comment, so it is something to look at and never a fault.
     *
     * @param  array<string, string>  $reached  the file of each reached class
     * @param  array<string, list<string>>  $names  the classes each class names
     * @param  array<string, true>  $roots
     * @return array<string, string>
     */
    private static function singleUserTypes(array $reached, array $names, array $roots): array
    {
        $users = [];

        foreach (array_keys($reached) as $user) {
            foreach ($names[$user] ?? [] as $type) {
                if ($type !== $user && isset($reached[$type]) && ! isset($roots[$type])) {
                    $users[$type][$user] = true;
                }
            }
        }

        $singleUsers = array_map(array_key_first(...), array_filter($users, static fn (array $typeUsers): bool => count($typeUsers) === 1));

        ksort($singleUsers);

        return $singleUsers;
    }

    /**
     * The test folders: the project's tests and every domain's.
     *
     * @param  string  $root
     * @return list<string>
     */
    private static function testFolders(string $root): array
    {
        $domains = DomainFileReader::pathsMatching("{$root}/domain/*");
        $domainRelative = array_map(static fn (string $path) => substr($path, strlen($root) + 1), $domains);

        return ['tests', ...array_map(static fn (string $domain) => "{$domain}/tests", $domainRelative)];
    }

    /**
     * Whether the word is named by a file other than the one that declares it.
     *
     * @param  array<string, array<string, true>>  $wordsByFile
     * @param  string  $word
     * @param  string  $declaringFile
     * @return bool
     */
    private static function isReferencedOutside(array $wordsByFile, string $word, string $declaringFile): bool
    {
        $references = array_keys($wordsByFile[$word] ?? []);

        return array_any($references, static fn (string $reference) => $reference !== $declaringFile);
    }

    /**
     * @param  array<string, true>  $names
     * @param  string  $method
     * @return bool
     */
    private static function isNamedAmong(array $names, string $method): bool
    {
        $plain = (string) preg_replace('/^scope/', '', $method);

        return isset($names[$method]) || isset($names[lcfirst($plain)]);
    }

    /**
     * @param  array<string, list<DeadCodeFacts>>  $scanned
     * @param  list<string>  $testFiles
     * @param  list<string>  $files
     * @param  list<string>  $rootFiles
     * @param  array<string, true>  $retained
     * @param  array<string, string>  $dead
     * @return list<string>
     */
    private static function codeOnlyTestsUse(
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

        foreach ([...$files, ...$rootFiles] as $file) {
            foreach ($scanned[$file] as $facts) {
                $isUntyped = $facts['types'] === [];
                $isRetained = array_any($facts['types'], static fn (string $type) => isset($retained[$type]));

                if (isset($entries[$file]) || $isUntyped || $isRetained) {
                    $productionMembers += array_fill_keys($facts['members'], true);

                    foreach ($facts['names'] as $name) {
                        $productionTypes[$name] = [...$productionTypes[$name] ?? [], ...$facts['types']];
                    }
                }
            }
        }

        foreach (array_intersect_key($dead, $testTypes) as $type => $file) {
            $findings[] = "{$file}:{$type}";
        }

        foreach (array_filter($files, self::isWrittenByHand(...)) as $file) {
            foreach ($scanned[$file] as $facts) {
                foreach ($facts['declarations'] as [$line, $owner, $member]) {
                    $isOnlyTested = ! self::isNamedAmong($productionMembers, $member)
                        && self::isNamedAmong($testMembers, $member);

                    $isOwnerDead = $owner !== '' && isset($dead[$owner]);

                    $users = $productionTypes[$owner] ?? [];

                    if (! $isOwnerDead && $isOnlyTested && ! self::isFrameworkCall($owner, $member, $users)) {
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
     * Each method of a domain's Api that neither another domain nor the example extension calls. A file calls one when it
     * names the contract and calls a method of that name on an object.
     *
     * @param  string  $root
     * @return list<string>
     */
    public static function unusedApiMethodsIn(string $root): array
    {
        $files = [...self::codeFiles($root), ...self::exampleFiles($root)];
        $scanned = CodeValidatorRegistry::findingsByFile(new DeadCodeValidator(), $files);
        $callsByName = [];
        $findings = [];

        foreach ($files as $file) {
            foreach ($scanned[$file] as $facts) {
                foreach ($facts['names'] as $name) {
                    $callsByName[$name][$file] = $facts['objectCalls'];
                }
            }
        }

        // The engine's own contract holds the finds every Api inherits, which is no Api of a domain.
        foreach (array_filter($files, str_starts_with(?, "{$root}/domain/")) as $file) {
            foreach ($scanned[$file] as $facts) {
                foreach ($facts['declarations'] as [$line, $owner, $method]) {
                    $isApi = in_array($owner, $facts['apis'], true);

                    if ($isApi && ! self::isCalledOutside($callsByName[$owner] ?? [], $method, $file)) {
                        $findings[] = "{$file}:{$line}:".class_basename($owner)."::{$method}";
                    }
                }
            }
        }

        return $findings;
    }

    /**
     * Whether a file outside the domain that declares the method calls it.
     *
     * @param  array<string, list<string>>  $callsByFile
     * @param  string  $method
     * @param  string  $declaringFile
     * @return bool
     */
    private static function isCalledOutside(array $callsByFile, string $method, string $declaringFile): bool
    {
        $sourceFolder = strstr($declaringFile, '/src/', before_needle: true).'/src/';

        foreach ($callsByFile as $file => $calls) {
            if (! str_starts_with($file, $sourceFolder) && in_array($method, $calls, true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether the file was written by hand: a relation trait the journal generates holds every read of its relation,
     * used or not, so its methods are never dead.
     */
    private static function isWrittenByHand(string $file): bool
    {
        return ! str_contains($file, '/Concerns/Api/');
    }

    /**
     * Whether the method is a relation of a model: the generated relation API is built from its relations, so a
     * relation is used even when no code calls it by name.
     */
    private static function isRelationOf(string $owner, string $method): bool
    {
        if (! Reflector::isStrictSubtype($owner, Model::class) || ! Reflector::of($owner)->hasMethod($method)) {
            return false;
        }

        $type = Reflector::of($owner)->method($method)->returnType();

        return $type->isDefined() && Reflector::isStrictSubtype($type->get()->name(), Relation::class);
    }

    /**
     * @param  string  $owner
     * @param  string  $method
     * @param  list<string>  $users
     * @return bool
     */
    private static function isFrameworkCall(string $owner, string $method, array $users): bool
    {
        if ($owner === '') {
            return false;
        }

        if (self::isRelationOf($owner, $method)) {
            return true;
        }

        if (str_starts_with($method, 'on') && Reflector::matchesType($owner, StateReceiver::class)) {
            return true;
        }

        if (str_starts_with($method, 'broadcast') && Reflector::matchesType($owner, ShouldBroadcast::class)) {
            return true;
        }

        $type = Reflector::find($owner);

        if ($type->isEmpty()) {
            return false;
        }

        $class = $type->get();

        if ($class->isTrait()) {
            return self::isTraitMethodCalledByFramework($class->name(), $method, $users);
        }

        $parents = [...$class->interfaces()];
        $parent = $class->parent();

        while ($parent->isDefined()) {
            $base = $parent->get();

            $parents[] = $base;

            $parent = $base->parent();
        }

        return array_any($parents, static function (Reflector $parent) use ($method): bool {
            $namespace = $parent->namespaceName();

            return ! Str::startsWith($namespace, ['App', 'Domain']) && ! DomainFolder::isInExtension($namespace)
                && $parent->hasMethod($method);
        });
    }

    /**
     * @param  class-string  $trait
     * @param  string  $method
     * @param  list<string>  $users
     * @return bool
     */
    private static function isTraitMethodCalledByFramework(string $trait, string $method, array $users): bool
    {
        $traitName = class_basename($trait);
        $isModelHook = $method === 'boot'.$traitName || $method === 'initialize'.$traitName;
        $isBroadcastHook = str_starts_with($method, 'broadcast');

        if (! $isModelHook && ! $isBroadcastHook) {
            return false;
        }

        $hook = $isModelHook ? Model::class : ShouldBroadcast::class;

        foreach ($users as $user) {
            if ($user !== $trait && Reflector::isStrictSubtype($user, $hook) && Reflector::of($user)->uses($trait)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  string  $root
     * @return list<string>
     */
    private static function codeFiles(string $root): array
    {
        $files = self::phpFilesUnder(["{$root}/app", ...DomainFileReader::foldersMatching("{$root}/domain/*/src")]);

        return array_values(array_filter($files, self::isCurrentCode(...)));
    }

    /**
     * The files of the example extension; none for a project without one.
     *
     * @param  string  $root
     * @return list<string>
     */
    private static function exampleFiles(string $root): array
    {
        return self::phpFilesUnder(DomainFileReader::foldersMatching("{$root}/".self::EXAMPLE_EXTENSION));
    }

    /**
     * Whether the file is code the walk judges: none marked `@deprecated`, which it leaves out.
     */
    private static function isCurrentCode(string $file): bool
    {
        return ! DeprecatedFile::is($file);
    }

    /**
     * Every word the hand-written Vue and TypeScript files hold, the generated types left out.
     *
     * @param  string  $root
     * @return array<string, true>
     */
    private static function frontendWordsIn(string $root): array
    {
        $words = [];

        $folders = ["{$root}/resources/js", ...DomainFileReader::foldersMatching("{$root}/domain/*/resources/js")];

        foreach ($folders as $folder) {
            foreach (FolderFileIndex::matching($folder, ['*.vue', '*.ts']) as $file) {
                if (str_contains($file, '/generated/')) {
                    continue;
                }

                preg_match_all('/[A-Z]\w+/', (string) file_get_contents($file), $found);

                $words += array_fill_keys($found[0], true);
            }
        }

        return $words;
    }

    /**
     * @param  string  $root
     * @return list<string>
     */
    private static function rootFiles(string $root): array
    {
        $folders = [];

        foreach (self::ROOT_PATHS as $path) {
            $foldersMatching = DomainFileReader::foldersMatching("{$root}/{$path}");

            array_push($folders, ...$foldersMatching);
        }

        return self::phpFilesUnder($folders);
    }

    /**
     * @param  list<string>  $folders
     * @return list<string>
     */
    private static function phpFilesUnder(array $folders): array
    {
        $files = array_merge(...array_map(FolderFileIndex::filesIn(...), $folders));

        return array_values(array_filter($files, str_ends_with(?, '.php')));
    }

    /**
     * Every class reached from the roots, following what each class names; a bus command reaches its handler.
     *
     * @param  list<string>  $roots
     * @param  array<string, list<string>>  $names
     * @param  array<string, string>  $declared
     * @return array<string, true>
     */
    private static function reachedFrom(array $roots, array $names, array $declared): array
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
     * Every word the project's files hold that may name something, by the files that hold it.
     *
     * @param  string  $root
     * @param  list<string>  $php
     * @return array<string, array<string, true>>
     */
    private static function referencesIn(string $root, array $php): array
    {
        $files = $php;
        $paths = array_map(static fn (string $folder) => "{$root}/{$folder}", self::REFERENCE_FOLDERS);

        $folders = [...$paths, ...DomainFileReader::foldersMatching("{$root}/domain/*/resources/js")];

        foreach ($folders as $path) {
            foreach (FolderFileIndex::filesIn($path) as $file) {
                if (! str_contains($file, '/generated/') && self::isReferenceFile($file)) {
                    $files[] = $file;
                }
            }
        }

        $rootFiles = array_filter(DomainFileReader::pathsMatching("{$root}/*"), self::isReferenceFile(...));

        $files = [...$files, ...$rootFiles, ...self::packageSourceFiles($root, $php)];

        $references = [];

        $unique = array_values(array_unique($files));

        foreach (ScanCache::findingsByFile(new DeadCodeTextScan(), $unique) as $file => $words) {
            foreach ($words as $word) {
                $references[$word][$file] = true;
            }
        }

        return $references;
    }

    /**
     * @param  string  $root
     * @param  list<string>  $php
     * @return list<string>
     */
    private static function packageSourceFiles(string $root, array $php): array
    {
        $packages = [];

        foreach ($php as $path) {
            if (dirname($path) !== "{$root}/config") {
                continue;
            }

            foreach (ParsedFile::filesMatching("{$root}/vendor/*/*/config/".basename($path)) as $config) {
                $packages[dirname($config, 2).'/src'] = true;
            }
        }

        return DomainFileReader::in(array_keys($packages));
    }

    /**
     * @param  string  $file
     * @return bool
     */
    private static function isReferenceFile(string $file): bool
    {
        $name = basename($file);

        $extensions = ['md', 'sh', 'php', 'ts', 'vue', 'yaml', 'yml', 'json'];

        return $name === 'Dockerfile'
            || str_starts_with($name, 'Dockerfile.')
            || in_array(pathinfo($name, PATHINFO_EXTENSION), $extensions, true);
    }

    /**
     * @param  array<string, list<DeadCodeFacts>>  $scanned
     * @param  list<string>  $paths
     * @param  array<string, array<string, true>>  $references
     * @return array<string, string>
     */
    private static function unusedRouteNames(array $scanned, array $paths, array $references): array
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
     * @param  array<string, list<DeadCodeFacts>>  $scanned
     * @param  list<string>  $paths
     * @return array<string, string>
     */
    private static function unreadSettings(array $scanned, array $paths): array
    {
        $declarations = [];
        $references = [];
        $unread = [];

        foreach ($paths as $path) {
            foreach ($scanned[$path] as $facts) {
                foreach ($facts['settings'] as $setting => $field) {
                    $declarations[$setting] = [$field, $path];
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
     * @param  string  $root
     * @param  array<string, list<DeadCodeFacts>>  $scanned
     * @param  list<string>  $paths
     * @param  array<string, array<string, true>>  $references
     * @return array<string, string>
     */
    private static function unreadConfigKeys(string $root, array $scanned, array $paths, array $references): array
    {
        $unread = [];
        $config = array_filter($paths, str_contains(?, '/config/'));
        $defaults = [];

        foreach ($config as $path) {
            $packageFiles = ParsedFile::filesMatching("{$root}/vendor/*/*/config/".basename($path));

            foreach (CodeValidatorRegistry::findings(new DeadCodeValidator(), $packageFiles) as $facts) {
                $defaults += array_fill_keys($facts['config'], true);
            }
        }

        $referenceNames = array_keys($references);

        foreach ($paths as $path) {
            foreach ($scanned[$path] as $facts) {
                foreach ($facts['config'] as $key) {
                    $isRead = isset($defaults[$key]) || self::isReferencedAmong($referenceNames, $key);

                    if (! $isRead) {
                        $unread[$key] = $path;
                    }
                }
            }
        }

        return $unread;
    }

    /**
     * Whether a reference is the key, or a key below it, or the key below the reference.
     *
     * @param  list<string>  $references
     * @param  string  $key
     * @return bool
     */
    private static function isReferencedAmong(array $references, string $key): bool
    {
        return array_any($references, static fn (string $reference) => $reference === $key
            || str_starts_with($reference, $key.'.') || str_starts_with($key, $reference.'.'));
    }

    /**
     * @param  string  $root
     * @param  array<string, list<DeadCodeFacts>>  $scanned
     * @return list<string>
     */
    private static function deadFrontendFiles(string $root, array $scanned): array
    {
        if (! is_dir("{$root}/resources/js")) {
            return [];
        }

        $registered = [];

        foreach ($scanned as $path => $scans) {
            $relative = substr($path, strlen($root) + 1);
            $domainFolder = DomainFileReader::domainFolderOf($relative);
            $scripts = $domainFolder === '' ? 'resources/js' : "domain/{$domainFolder}/resources/js";

            foreach ($scans as $facts) {
                foreach ($facts['components'] as $component) {
                    $folders = str_starts_with($component, 'exports/') ? self::scriptFolders($root) : [$scripts];

                    foreach ($folders as $folder) {
                        $registered["{$folder}/{$component}.vue"] = true;
                    }
                }
            }
        }

        return FrontendLayout::forProject($root)->unimportedFiles(array_keys($registered));
    }

    /**
     * The folder with the scripts of each domain, any of which may own an export another domain names.
     *
     * @param  string  $root
     * @return list<string>
     */
    private static function scriptFolders(string $root): array
    {
        $folders = glob("{$root}/{domain/*,domain/Core/*}/resources/js", GLOB_BRACE | GLOB_ONLYDIR) ?: [];

        return array_map(static fn (string $folder): string => substr($folder, strlen($root) + 1), $folders);
    }
}
