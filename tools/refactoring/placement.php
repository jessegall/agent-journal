<?php

declare(strict_types=1);

/*
 * Lists the free classes of app (Data, Support classes, exceptions, repositories, queries) that live away from where their users
 * meet: a class used by one subject alone belongs in that subject. --list prints move.php lines. --folders lists the
 * top folders that own no model: one most subjects use belongs in Support, one only one subject uses joins it.
 *
 *   php tools/refactoring/placement.php [--list|--apply] [--folders|--groups|--nested] [<root>]
 *       --apply moves every class it lists through move.php, with every reference.
 */

ini_set('memory_limit', '1G');

require_once __DIR__.'/../../vendor/autoload.php';
require_once __DIR__.'/php-parse.php';
require_once __DIR__.'/name-word-splitting.php';

use Illuminate\Support\Str;
use PhpParser\Node;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\Enum_;
use PhpParser\Node\Stmt\Interface_;
use PhpParser\Node\Stmt\Namespace_;
use PhpParser\Node\Stmt\Use_;
use PhpParser\NodeFinder;
use Tests\Support\ScanCache\DomainFileReader;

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

/**
 * Folders whose classes stay where they are whoever uses them: core's validation rules and their attributes.
 */
const FIXED_HOMES = [
    'App\\Data\\Validation\\Rules',
    'App\\Data\\Attributes\\Rules',
    // The scopes every reader picks from, which the reading-records guideline keeps together.
    'App\\Support\\Resolver\\Scopes',
];

// These folders already group classes by their architectural role.
const ROLE_FOLDERS = [
    'Attributes',
    'Commands',
    'Concerns',
    'Contracts',
    'Controllers',
    'Data',
    'Enums',
    'Events',
    'Exceptions',
    'Jobs',
    'Listeners',
    'Middleware',
    'Models',
    'Pipes',
    'Policies',
    'Queries',
    'Repositories',
    'Requests',
    'Resolvers',
    'States',
    'Tools',
];

// A folder this many subjects use serves them all.
const HELPER_USER_MINIMUM = 4;

/**
 * The folders of a project whose classes the checks place: app and each domain's src.
 *
 * @return list<string>
 */
function placementCodeRoots(string $root): array
{
    return [
        "{$root}/app",
        ...(DomainFileReader::foldersMatching("{$root}/domain/*/src")),
    ];
}

/**
 * What one file holds for the placement checks, as its one entry: the words it names, the types it declares with the
 * class each extends and the interfaces it implements, the classes it imports with the namespace that imports them,
 * and every class it names.
 *
 * @param  list<Node>  $tree
 * @return list<array{words: array<string, true>, types: array<string, array{base: string, implements: list<string>}>, imports: list<array{string, string}>, references: list<string>}>
 */
function placementFactsIn(string $file, string $code, array $tree): array
{
    preg_match_all('/\w+/', $code, $words);
    $finder = new NodeFinder();
    $types = [];
    $imports = [];

    foreach ($finder->findInstanceOf($tree, Namespace_::class) as $namespace) {
        $namespaceName = $namespace->name?->toString() ?? '';
        $types = [
            ...$types,
            ...declaredTypesIn($namespace, $finder),
        ];

        foreach ($finder->findInstanceOf($namespace->stmts, Use_::class) as $use) {
            foreach ($use->uses as $imported) {
                $imports[] = [
                    $imported->name->toString(),
                    $namespaceName,
                ];
            }
        }
    }

    return [[
        'words' => array_fill_keys($words[0], true),
        'types' => $types,
        'imports' => $imports,
        'references' => array_keys(classReferences($finder, $tree)),
    ]];
}

/**
 * The classes, interfaces and enums a namespace declares, each with the full name of the class it extends and of the
 * interfaces it implements.
 *
 * @return array<string, array{base: string, implements: list<string>}>
 */
function declaredTypesIn(Namespace_ $namespace, NodeFinder $finder): array
{
    $namespaceName = $namespace->name?->toString() ?? '';
    $imports = importsOf($namespace);
    $types = [];

    foreach ($finder->find($namespace->stmts, fn ($node) => $node instanceof Class_ || $node instanceof Interface_ || $node instanceof Enum_) as $type) {
        $extends = $type instanceof Class_ && $type->extends instanceof Name ? $type->extends->toString() : '';
        $implements = $type instanceof Class_ ? array_map(fn (Name $name) => $imports[$name->toString()] ?? $namespaceName.'\\'.$name->toString(), $type->implements) : [];

        if ($type->name !== null) {
            $types["{$namespaceName}\\{$type->name}"] = [
                'base' => $imports[$extends] ?? $extends,
                'implements' => $implements,
            ];
        }
    }

    return $types;
}

/**
 * The facts of each PHP file under the folders, read and parsed here, by the file's path.
 *
 * @param  list<string>  $folders
 * @return array<string, array{words: array<string, true>, types: array<string, array{base: string, implements: list<string>}>, imports: list<array{string, string}>, references: list<string>}>
 */
function placementFactsUnder(array $folders): array
{
    $facts = [];

    foreach ($folders as $folder) {
        foreach (DomainFileReader::filesUnder($folder) as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }

            $path = $file->getPathname();
            $code = (string) file_get_contents($path);
            $facts[$path] = placementFactsIn($path, $code, parsedOnce($path, $code))[0];
        }
    }

    return $facts;
}

/**
 * The facts of the files under a folder.
 *
 * @param  array<string, array<string, mixed>>  $facts
 * @return array<string, array<string, mixed>>
 */
function factsUnder(array $facts, string $folder): array
{
    return array_filter($facts, fn (string $path) => str_starts_with($path, rtrim($folder, '/').'/'), ARRAY_FILTER_USE_KEY);
}

/**
 * What the placement checks print for the project at the root, from each file's facts, with whether the run passes.
 * The modes are --list, and one of --folders, --groups or --nested.
 *
 * @param  array<string, array{words: array<string, true>, types: array<string, array{base: string, implements: list<string>}>, imports: list<array{string, string}>, references: list<string>}>  $facts
 * @param  list<string>  $modes
 * @return array{lines: list<string>, passes: bool}
 */
function placementLines(array $facts, string $root, array $modes): array
{
    $isListing = in_array('--list', $modes, true);
    $isListingGroups = in_array('--groups', $modes, true);
    $isListingNested = in_array('--nested', $modes, true);
    $codeRoots = placementCodeRoots($root);

    if ($isListingGroups || $isListingNested) {
        $lines = [];

        foreach ($codeRoots as $codeRoot) {
            foreach (foldersIn($codeRoot) as $folder) {
                $found = $isListingGroups ? groupsIn($folder, $isListing, $root, $facts) : nestingIn($folder, $isListing, $root);
                array_push($lines, ...$found);
            }
        }

        sort($lines);

        return [
            'lines' => $lines,
            'passes' => true,
        ];
    }

    $appFacts = factsUnder($facts, "{$root}/app");
    $declared = [];
    $users = [];

    foreach ($appFacts as $fileFacts) {
        foreach (array_keys($fileFacts['types']) as $type) {
            $declared[$type] = true;
        }

        foreach ($fileFacts['imports'] as [$imported, $namespaceName]) {
            $users[$imported][] = $namespaceName;
        }
    }

    if (in_array('--folders', $modes, true)) {
        return [
            'lines' => folderFindings(array_keys($declared), $users, $root),
            'passes' => true,
        ];
    }

    $faults = [];

    foreach ($codeRoots as $codeRoot) {
        foreach (foldersIn($codeRoot) as $folder) {
            array_push($faults, ...nestingIn($folder, $isListing, $root));
        }
    }

    foreach (array_keys($declared) as $class) {
        $pieces = explode('\\', $class);
        $isFree = count($pieces) > 3 && array_intersect(array_slice($pieces, 1, -1), FREE_KINDS) !== [];
        $subjects = array_values(array_diff(array_unique(array_map(
            fn (string $namespace) => explode('\\', $namespace)[1] ?? '',
            $users[$class] ?? [],
        )), NO_SUBJECTS));

        // A domain that uses it makes it shared with that subject, so it stays where both reach it.
        if (! $isFree || count($subjects) !== 1 || $subjects[0] === $pieces[1] || hasFixedHome($class)
            || isUsedInItsSubject($class, $appFacts, $root) || usingDomains($class, $facts, $root) !== []) {
            continue;
        }

        // A class leaving Support goes into the subject's own kind folder, such as Exceptions or Data.
        $home = array_slice($pieces, 2);
        $typeAt = array_key_first(array_filter($home, fn (string $piece) => in_array($piece, [
            'Data',
            'Exceptions',
            'Repositories',
            'Queries',
        ], true)));
        $home = $pieces[1] === 'Support' && $typeAt !== null ? array_slice($home, $typeAt) : $home;
        $target = implode('\\', ['App', $subjects[0], ...$home]);
        $faults[] = $isListing ? "{$class} {$target} # used by {$subjects[0]} alone" : "{$class} is used by {$subjects[0]} alone: move it to {$target}";
    }

    array_push($faults, ...misfiledTypes($codeRoots, $facts, $root, $isListing));
    array_push($faults, ...misplacedDataSupport($codeRoots, $facts, $root, $isListing));
    sort($faults);

    return [
        'lines' => $faults,
        'passes' => $faults === [] || $isListing,
    ];
}

/**
 * @param  list<string>  $arguments
 */
function runPlacement(array $arguments): int
{
    $modes = array_values(array_filter($arguments, fn (string $argument) => str_starts_with($argument, '--')));
    $roots = array_values(array_filter($arguments, fn (string $argument) => ! str_starts_with($argument, '--')));
    $root = $roots[0] ?? dirname(__DIR__, 2);
    $isApplying = in_array('--apply', $modes, true);
    $listingModes = $isApplying ? [...array_diff($modes, ['--apply']), '--list'] : $modes;
    $result = placementLines(placementFactsUnder(placementCodeRoots($root)), $root, $listingModes);
    echo implode("\n", $result['lines']), $result['lines'] === [] ? '' : "\n";

    if ($isApplying && $result['lines'] !== []) {
        return movePlacedClasses($result['lines']);
    }

    if ($result['passes']) {
        return 0;
    }

    return 1;
}

/**
 * Moves the listed classes through move.php, which moves every reference with them, and answers its exit code.
 *
 * @param  list<string>  $moveLines  lines `Old New` or `Old New # why`
 */
function movePlacedClasses(array $moveLines): int
{
    $moves = [];

    // A class may be listed for two reasons; it moves once.
    foreach ($moveLines as $line) {
        [$class, $target] = explode(' ', $line);
        $moves[$class] = "{$class} {$target}";
    }

    $listFile = tempnam(sys_get_temp_dir(), 'placement-moves-');
    file_put_contents($listFile, implode("\n", $moves)."\n");
    $moveTool = __DIR__.'/move.php';
    passthru(escapeshellarg(PHP_BINARY).' '.escapeshellarg($moveTool).' --list='.escapeshellarg($listFile), $exitCode);
    unlink($listFile);

    return $exitCode;
}

// Run as a command, not when another tool loads these functions.
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    exit(runPlacement(array_slice($argv, 1)));
}

/**
 * A Laravel Data support class (a cast, transformer, normalizer, name mapper or validation attribute) that several
 * subjects use lives in App\\Data\\<Kind>; one in App\\Data that a single subject uses moves into that subject.
 *
 * @param  list<string>  $codeRoots
 * @param  array<string, array{words: array<string, true>, types: array<string, array{base: string, implements: list<string>}>, imports: list<array{string, string}>, references: list<string>}>  $facts
 * @return list<string>
 */
function misplacedDataSupport(array $codeRoots, array $facts, string $root, bool $isListing): array
{
    $faults = [];
    $appFacts = factsUnder($facts, "{$root}/app");

    foreach (typesIn($facts, $codeRoots) as $class => $type) {
        $type = dataSupportKind($type);
        $pieces = explode('\\', $class);

        if ($type === null || $pieces[0] !== 'App' || hasFixedHome($class)) {
            continue;
        }

        $subjects = [
            ...usingSubjects($class, $appFacts, $root),
            ...usingDomains($class, $facts, $root),
        ];
        $isShared = count(array_unique($subjects)) > 1;
        $isInData = $pieces[1] === 'Data';
        $name = end($pieces);
        $target = match (true) {
            $isShared && ! $isInData => "App\\Data\\{$type}\\{$name}",
            ! $isShared && $isInData && count($subjects) === 1 && ! str_contains($subjects[0], '\\') => "App\\{$subjects[0]}\\{$type}\\{$name}",
            default => null,
        };

        if ($target !== null) {
            $faults[] = $isListing ? "{$class} {$target} # Laravel Data support" : "{$class} is Laravel Data support: move it to {$target}";
        }
    }

    return $faults;
}

/**
 * The App\\Data folder a Laravel Data support class belongs in, read from what it implements or extends; none for any
 * other class.
 *
 * @param  array{base: string, implements: list<string>}  $type
 */
function dataSupportKind(array $type): string|null
{
    $types = [
        'Spatie\\LaravelData\\Casts\\Cast' => 'Casts',
        'Spatie\\LaravelData\\Transformers\\Transformer' => 'Transformers',
        'Spatie\\LaravelData\\Normalizers\\Normalizer' => 'Normalizers',
        'Spatie\\LaravelData\\Mappers\\NameMapper' => 'Mappers',
    ];

    foreach ($type['implements'] as $interface) {
        if (array_key_exists($interface, $types)) {
            return $types[$interface];
        }
    }

    if (str_starts_with($type['base'], 'Spatie\\LaravelData\\Attributes\\Validation\\')) {
        return 'Validation';
    }

    return null;
}

/**
 * The domains whose source names the class, each as Domain\\<Name>.
 *
 * @param  array<string, array{words: array<string, true>, types: array<string, array{base: string, implements: list<string>}>, imports: list<array{string, string}>, references: list<string>}>  $facts
 * @return list<string>
 */
function usingDomains(string $class, array $facts, string $root): array
{
    $pieces = explode('\\', $class);
    $shortName = end($pieces);
    $domains = [];

    foreach (DomainFileReader::foldersMatching("{$root}/domain/*/src") as $source) {
        foreach (factsUnder($facts, $source) as $fileFacts) {
            if (isset($fileFacts['words'][$shortName])) {
                $domains[] = 'Domain\\'.basename(dirname($source));

                break;
            }
        }
    }

    return $domains;
}

/**
 * A value class sits in its namespace's Data, Dtos or Resources folder (page objects keep Http\\View), and an event,
 * Dto only one other subject uses lives there; a Resource stays with its model and a contract with the subject that asks.
 *
 * @param  list<string>  $codeRoots
 * @param  array<string, array{words: array<string, true>, types: array<string, array{base: string, implements: list<string>}>, imports: list<array{string, string}>, references: list<string>}>  $facts
 * @return list<string>
 */
function misfiledTypes(array $codeRoots, array $facts, string $root, bool $isListing): array
{
    $types = typesIn($facts, $codeRoots);
    $appFacts = factsUnder($facts, "{$root}/app");
    $targets = [];

    foreach ($types as $class => $type) {
        $targets[$class] = valueFolderTarget($class, $type['base']) ?? usingSubjectTarget($class, $appFacts, $root);
    }

    foreach (localEventGroups($types) as $group => $members) {
        $memberTargets = array_map(fn (string $member) => $targets[$member], $members);
        $memberSubjects = array_unique(array_map(fn (string|null $target) => explode('\\', (string) $target)[1] ?? '', $memberTargets));
        $isMovingWhole = ! in_array(null, $memberTargets, true) && count($memberSubjects) === 1;

        // A group moves whole, its contract with its events, or not at all.
        foreach ($members as $member) {
            $targets[$member] = $isMovingWhole ? $targets[$member] : null;
        }

        $targets[$group] = $isMovingWhole ? groupTarget($group, $memberSubjects[0]) : null;
    }

    $faults = [];

    foreach (array_filter($targets) as $class => $target) {
        $faults[] = $isListing ? "{$class} {$target}" : "{$class} is misfiled: move it to {$target}";
    }

    return $faults;
}

/**
 * The groups each subject declares for its own events: a contract of the subject and the classes of that subject
 * implementing it.
 *
 * @param  array<string, array{base: string, implements: list<string>}>  $types
 * @return array<string, list<string>> group => members
 */
function localEventGroups(array $types): array
{
    $groups = [];

    foreach ($types as $class => $type) {
        $subject = explode('\\', $class)[1] ?? '';

        foreach ($type['implements'] as $interface) {
            if (str_starts_with($interface, "App\\{$subject}\\Contracts\\") && isset($types[$interface])) {
                $groups[$interface][] = $class;
            }
        }
    }

    return $groups;
}

/**
 * The same contract under the subject its whole group moves to.
 */
function groupTarget(string $group, string $subject): string
{
    $pieces = explode('\\', $group);
    $contractsAt = (int) array_search('Contracts', $pieces, true);

    return implode('\\', ['App', $subject, ...array_slice($pieces, $contractsAt)]);
}

/**
 * Every class, interface and enum of the code roots with the full name of the class it extends.
 *
 * @param  array<string, array{words: array<string, true>, types: array<string, array{base: string, implements: list<string>}>, imports: list<array{string, string}>, references: list<string>}>  $facts
 * @param  list<string>  $codeRoots
 * @return array<string, array{base: string, implements: list<string>}>
 */
function typesIn(array $facts, array $codeRoots): array
{
    $types = [];

    foreach ($codeRoots as $codeRoot) {
        foreach (factsUnder($facts, $codeRoot) as $fileFacts) {
            $types = [
                ...$types,
                ...$fileFacts['types'],
            ];
        }
    }

    return $types;
}

/**
 * @return array<string, string> short name => full name
 */
function importsOf(Namespace_ $namespace): array
{
    $imports = [];

    foreach (new NodeFinder()->findInstanceOf($namespace->stmts, Use_::class) as $use) {
        foreach ($use->uses as $imported) {
            $imports[$imported->getAlias()->toString()] = $imported->name->toString();
        }
    }

    return $imports;
}

/**
 * Where a Data, Dto or Resource belongs when it sits outside its kind folder: the same namespace's Data, Dtos or
 * Resources folder; none for one in place, a page object under Http\\View or a value with a project base.
 */
function valueFolderTarget(string $class, string $base): string|null
{
    $typeFolder = match ($base) {
        'Spatie\\LaravelData\\Data' => 'Data',
        'Spatie\\LaravelData\\Dto' => 'Dtos',
        'Spatie\\LaravelData\\Resource' => 'Resources',
        default => null,
    };
    $pieces = explode('\\', $class);
    $namespace = array_slice($pieces, 0, -1);
    $isPageObject = str_contains($class, '\\Http\\View\\') || str_contains($class, '\\Http\\Pages\\');

    if ($typeFolder === null || $isPageObject || array_intersect($namespace, ['Data', 'Dtos', 'Resources']) !== []) {
        return null;
    }

    return implode('\\', [...$namespace, $typeFolder, end($pieces)]);
}

/**
 * Where an event or value belongs when its own subject never names it and the files that do all sit in one other
 * subject, such as an event that only the Shell raises and listens to.
 *
 * @param  array<string, array{words: array<string, true>, types: array<string, array{base: string, implements: list<string>}>, imports: list<array{string, string}>, references: list<string>}>  $appFacts
 */
function usingSubjectTarget(string $class, array $appFacts, string $root): string|null
{
    $pieces = explode('\\', $class);
    $typeAt = array_key_first(array_filter($pieces, fn (string $piece) => in_array($piece, ['Events', 'Dtos'], true)));

    if ($pieces[0] !== 'App' || $typeAt === null || in_array($pieces[1], NO_SUBJECTS, true) || isUsedInItsSubject($class, $appFacts, $root)) {
        return null;
    }

    $subjects = usingSubjects($class, $appFacts, $root);

    if (count($subjects) === 1) {
        return implode('\\', ['App', $subjects[0], ...array_slice($pieces, $typeAt)]);
    }

    return null;
}

/**
 * The subjects of app whose files name the class, ways in and wiring left out.
 *
 * @param  array<string, array{words: array<string, true>, types: array<string, array{base: string, implements: list<string>}>, imports: list<array{string, string}>, references: list<string>}>  $appFacts
 * @return list<string>
 */
function usingSubjects(string $class, array $appFacts, string $root): array
{
    $pieces = explode('\\', $class);
    $subjectPath = $root.'/app/'.implode('/', array_slice($pieces, 1)).'.php';
    $shortName = end($pieces);
    $subjects = [];

    foreach ($appFacts as $path => $fileFacts) {
        $location = explode('/', substr($path, strlen("{$root}/app/")));
        $subject = count($location) > 1 ? $location[0] : '';

        if ($path !== $subjectPath && ! in_array($subject, NO_SUBJECTS, true) && isset($fileFacts['words'][$shortName])) {
            $subjects[$subject] = true;
        }
    }

    return array_keys($subjects);
}

/**
 * Whether the class sits in a folder whose classes stay where they are.
 */
function hasFixedHome(string $class): bool
{
    $namespace = substr($class, 0, (int) strrpos($class, '\\'));

    return in_array($namespace, FIXED_HOMES, true);
}

/**
 * Whether a file of the class's own subject, other than its own, names it: a class of the same subject needs no import.
 *
 * @param  array<string, array{words: array<string, true>, types: array<string, array{base: string, implements: list<string>}>, imports: list<array{string, string}>, references: list<string>}>  $appFacts
 */
function isUsedInItsSubject(string $class, array $appFacts, string $root): bool
{
    $pieces = explode('\\', $class);
    $folder = "{$root}/app/{$pieces[1]}/";
    $subjectPath = $root.'/app/'.implode('/', array_slice($pieces, 1)).'.php';
    $shortName = end($pieces);

    foreach ($appFacts as $path => $fileFacts) {
        if ($path !== $subjectPath && str_starts_with($path, $folder) && isset($fileFacts['words'][$shortName])) {
            return true;
        }
    }

    return false;
}

/**
 * Each top folder of app that owns no model, with what its users say it is: code many subjects use, or a part of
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
            $findings[] = "{$folder} owns no model and serves ".count($names).' subjects: shared code for App\\Support';
        } elseif (count($names) === 1) {
            $findings[] = "{$folder} owns no model and only {$names[0]} uses it: part of App\\{$names[0]}";
        }
    }

    sort($findings);

    return $findings;
}

/** @return iterable<string> */
function foldersIn(string $root): iterable
{
    yield $root;

    $folders = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::SELF_FIRST,
    );

    foreach ($folders as $folder) {
        if ($folder->isDir()) {
            yield $folder->getPathname();
        }
    }
}

/** @return list<string> */
function nestingIn(string $folder, bool $isListing, string $root): array
{
    $name = basename($folder);
    $words = wordsOf($name);

    if (count($words) !== 2 || in_array($name, ROLE_FOLDERS, true)) {
        return [];
    }

    [$subject, $role] = array_map(ucfirst(...), $words);
    $parent = dirname($folder).'/'.Str::pluralStudly($subject);

    if (! is_dir($parent)) {
        return [];
    }

    $relative = substr($folder, strlen($root) + 1);
    $target = substr($parent, strlen($root) + 1).'/'.$role;

    if (! $isListing) {
        return ["{$relative} belongs in {$target}"];
    }

    return nestedClassMoves($folder, $relative, $target);
}

/** @return list<string> */
function nestedClassMoves(string $folder, string $relative, string $target): array
{
    $oldNamespace = namespaceOf($relative);
    $newNamespace = namespaceOf($target);
    $lines = [];

    foreach (foldersIn($folder) as $child) {
        foreach (DomainFileReader::pathsMatching("{$child}/*.php") as $file) {
            $suffix = str_replace('/', '\\', substr($file, strlen($folder), -4));
            $lines[] = "{$oldNamespace}{$suffix} {$newNamespace}{$suffix} # nest {$relative} in {$target}";
        }
    }

    return $lines;
}

/**
 * @param  array<string, array{words: array<string, true>, types: array<string, array{base: string, implements: list<string>}>, imports: list<array{string, string}>, references: list<string>}>  $facts
 * @return list<string>
 */
function groupsIn(string $folder, bool $isListing, string $root, array $facts): array
{
    $loose = DomainFileReader::pathsMatching("{$folder}/*.php");

    if (count($loose) <= GROUP_FOLDER_MINIMUM || in_array(basename($folder), ROLE_FOLDERS, true)) {
        return [];
    }

    $relative = substr($folder, strlen($root) + 1);
    $namespace = namespaceOf($relative);
    $shortNames = array_map(fn (string $file) => basename($file, '.php'), $loose);
    $names = array_map(fn (string $name) => "{$namespace}\\{$name}", $shortNames);
    $families = array_combine($names, array_map(fn (string $name) => substr(wordsOf($name)[0], 0, 3), $shortNames));
    $parents = array_combine($names, $names);
    $usedBy = array_fill_keys($names, 0);
    $neighbours = [];

    foreach ($loose as $index => $file) {
        $class = $names[$index];
        $references = array_fill_keys($facts[$file]['references'] ?? [], true);

        foreach (array_keys(array_intersect_key($references, $parents)) as $other) {
            if ($other === $class) {
                continue;
            }

            $usedBy[$other]++;
            $neighbours[$class][$other] = true;
            $neighbours[$other][$class] = true;

            if ($families[$class] === $families[$other]) {
                $parents[rootOf($parents, $class)] = rootOf($parents, $other);
            }
        }
    }

    $groups = [];

    foreach ($names as $name) {
        $groups[rootOf($parents, $name)][] = $name;
    }

    $groups = includeRelatedClasses($groups, $parents, $neighbours);

    $lines = [];

    foreach ($groups as $members) {
        if (count($members) < 3 || count($members) > count($names) / 2 || ! isCohesive($members, $neighbours)) {
            continue;
        }

        $groupFamily = $families[$members[0]];
        usort($members, fn (string $one, string $two) => [
            $families[$two] === $groupFamily,
            $usedBy[$two],
            $one,
        ] <=> [
            $families[$one] === $groupFamily,
            $usedBy[$one],
            $two,
        ]);
        $shortNames = array_map(fn (string $class) => substr($class, strlen($namespace) + 1), $members);
        $group = groupFolder($folder, $shortNames);

        foreach ($shortNames as $member) {
            if ($isListing && $group === '') {
                continue;
            }

            $label = $group === '' ? 'name?' : $group;
            $lines[] = $isListing
                ? "{$namespace}\\{$member} {$namespace}\\{$label}\\{$member} # related loose classes"
                : "{$relative}: {$label}/ <- {$member}";
        }
    }

    return $lines;
}

/**
 * @param  list<Node>  $tree
 * @return array<string, true>
 */
function classReferences(NodeFinder $finder, array $tree): array
{
    $references = [];

    foreach ($finder->findInstanceOf($tree, Name::class) as $name) {
        $resolved = $name->getAttribute('resolvedName');

        if ($resolved instanceof Name) {
            $references[$resolved->toString()] = true;
        }
    }

    return $references;
}

/**
 * @param  array<string, list<string>>  $groups
 * @param  array<string, string>  $parents
 * @param  array<string, array<string, true>>  $neighbours
 * @return array<string, list<string>>
 */
function includeRelatedClasses(array $groups, array $parents, array $neighbours): array
{
    $expanded = $groups;

    foreach ($groups as $root => $members) {
        if (count($members) !== 1 || ! isset($neighbours[$root])) {
            continue;
        }

        $votes = array_count_values(array_map(
            fn (string $neighbour) => rootOf($parents, $neighbour),
            array_keys($neighbours[$root]),
        ));
        arsort($votes);
        $preferred = array_key_first($votes);

        if ($votes[$preferred] < 2 || $votes[$preferred] <= count($neighbours[$root]) / 2) {
            continue;
        }

        $expanded[$preferred][] = $root;
        unset($expanded[$root]);
    }

    return $expanded;
}

/**
 * @param  list<string>  $members
 * @param  array<string, array<string, true>>  $neighbours
 */
function isCohesive(array $members, array $neighbours): bool
{
    $inside = 0;
    $outside = 0;
    $membership = array_fill_keys($members, true);

    foreach ($members as $member) {
        $edges = $neighbours[$member] ?? [];
        $inside += count(array_intersect_key($edges, $membership));
        $outside += count(array_diff_key($edges, $membership));
    }

    return $inside / 2 > $outside;
}

/** @param list<string> $members */
function groupFolder(string $folder, array $members): string
{
    $words = array_map(fn (string $name) => wordsOf($name)[0], $members);
    $centre = $words[0];
    $family = substr($centre, 0, 3);
    $shared = array_filter($words, fn (string $word) => str_starts_with($word, $family));

    if (count($shared) < 2) {
        return '';
    }

    $prefix = $centre;

    foreach ($shared as $word) {
        while (! str_starts_with($word, $prefix)) {
            $prefix = substr($prefix, 0, -1);
        }
    }

    foreach (DomainFileReader::foldersMatching("{$folder}/*") as $child) {
        if (str_starts_with(strtolower(basename($child)), $prefix)) {
            return basename($child);
        }
    }

    foreach ($shared as $word) {
        if ($word === $prefix || str_ends_with($word, 'ion')) {
            return ucfirst($word);
        }
    }

    return ucfirst($prefix);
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

    $pieces = explode('/', $relative);

    return rtrim('Domain\\'.$pieces[1].'\\'.implode('\\', array_slice($pieces, 3)), '\\');
}
