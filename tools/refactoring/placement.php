<?php

declare(strict_types=1);

/*
 * Lists the free classes of app (Data, Support helpers, exceptions, repositories, queries) that live away from where their users
 * meet: a class used by one subject alone belongs in that subject. --list prints move.php lines. --folders lists the
 * top folders that own no model: one most subjects use is a helper for Support, one only one subject uses joins it.
 *
 *   php tools/refactoring/placement.php [--list] [--folders|--groups|--nested] [<root>]
 */

ini_set('memory_limit', '1G');

require_once __DIR__.'/../../vendor/autoload.php';
require_once __DIR__.'/php-parse.php';
require_once __DIR__.'/name-word-splitting.php';

use Illuminate\Support\Str;
use PhpParser\Node\Name;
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

/**
 * Folders whose classes stay where they are whoever uses them: core's validation rules and their attributes.
 */
const FIXED_HOMES = [
    'App\\Data\\Validation\\Rules',
    'App\\Data\\Attributes\\Rules',
];

// These folders already group classes by their architectural role.
const ROLE_FOLDERS = [
    'Attributes',
    'CommandMiddleware',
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

$isListing = in_array('--list', $argv, true);
$isListingFolders = in_array('--folders', $argv, true);
$isListingGroups = in_array('--groups', $argv, true);
$isListingNested = in_array('--nested', $argv, true);
$root = array_values(array_filter(array_slice($argv, 1), fn (string $argument) => ! str_starts_with($argument, '--')))[0]
    ?? dirname(__DIR__, 2);

$codeRoots = [
    "{$root}/app",
    ...(glob("{$root}/domain/*/src", GLOB_ONLYDIR) ?: []),
];
$finder = new NodeFinder();

if ($isListingGroups || $isListingNested) {
    $lines = [];

    foreach ($codeRoots as $codeRoot) {
        foreach (foldersIn($codeRoot) as $folder) {
            $found = $isListingGroups ? groupsIn($folder, $isListing, $root) : nestingIn($folder, $isListing, $root);
            array_push($lines, ...$found);
        }
    }

    sort($lines);
    echo implode("\n", $lines), $lines === [] ? '' : "\n";
    exit(0);
}

$declared = [];
$users = [];
$texts = [];

foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator("{$root}/app")) as $file) {
    if ($file->getExtension() !== 'php') {
        continue;
    }

    $text = (string) file_get_contents($file->getPathname());
    $texts[$file->getPathname()] = $text;

    foreach ($finder->findInstanceOf(statementsOf($file->getPathname()), Namespace_::class) as $namespace) {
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
        || isUsedInItsSubject($class, $texts, $root) || usingDomains($class, $root) !== []) {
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

array_push($faults, ...misfiledTypes($codeRoots, $texts, $root, $isListing));
array_push($faults, ...misplacedDataSupport($codeRoots, $texts, $root, $isListing));

sort($faults);
echo implode("\n", $faults), $faults === [] ? '' : "\n";
exit($faults === [] || $isListing ? 0 : 1);

/**
 * A Laravel Data support class (a cast, transformer, normalizer, name mapper or validation attribute) that several
 * subjects use lives in App\\Data\\<Kind>; one in App\\Data that a single subject uses moves into that subject.
 *
 * @param  list<string>  $codeRoots
 * @param  array<string, string>  $texts
 * @return list<string>
 */
function misplacedDataSupport(array $codeRoots, array $texts, string $root, bool $isListing): array
{
    $faults = [];

    foreach (typesIn($codeRoots) as $class => $type) {
        $type = dataSupportKind($type);
        $pieces = explode('\\', $class);

        if ($type === null || $pieces[0] !== 'App' || hasFixedHome($class)) {
            continue;
        }

        $subjects = [
            ...usingSubjects($class, $texts, $root),
            ...usingDomains($class, $root),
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
 * @return list<string>
 */
function usingDomains(string $class, string $root): array
{
    $pieces = explode('\\', $class);
    $word = '/\\b'.preg_quote(end($pieces), '/').'\\b/';
    $domains = [];

    foreach (glob("{$root}/domain/*/src", GLOB_ONLYDIR) ?: [] as $source) {
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($source)) as $file) {
            if ($file->getExtension() === 'php' && preg_match($word, (string) file_get_contents($file->getPathname())) === 1) {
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
 * @param  array<string, string>  $texts
 * @return list<string>
 */
function misfiledTypes(array $codeRoots, array $texts, string $root, bool $isListing): array
{
    $types = typesIn($codeRoots);
    $targets = [];

    foreach ($types as $class => $type) {
        $targets[$class] = valueFolderTarget($class, $type['base']) ?? usingSubjectTarget($class, $texts, $root);
    }

    foreach (ownGroupsOf($types) as $group => $members) {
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
function ownGroupsOf(array $types): array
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
 * The file's statements, parsed once for the whole run.
 *
 * @return array<PhpParser\\Node\\Stmt>
 */
function statementsOf(string $path): array
{
    static $statements = [];

    return $statements[$path] ??= parsedOnce($path, (string) file_get_contents($path));
}

/**
 * Every class, interface and enum of the code roots with the full name of the class it extends.
 *
 * @param  list<string>  $codeRoots
 * @return array<string, array{base: string, implements: list<string>}>
 */
function typesIn(array $codeRoots): array
{
    $finder = new NodeFinder();
    $types = [];

    foreach ($codeRoots as $codeRoot) {
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($codeRoot)) as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }

            foreach ($finder->findInstanceOf(statementsOf($file->getPathname()), Namespace_::class) as $namespace) {
                $namespaceName = $namespace->name?->toString() ?? '';
                $imports = importsOf($namespace);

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
            }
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
 * @param  array<string, string>  $texts
 */
function usingSubjectTarget(string $class, array $texts, string $root): string|null
{
    $pieces = explode('\\', $class);
    $typeAt = array_key_first(array_filter($pieces, fn (string $piece) => in_array($piece, ['Events', 'Dtos'], true)));

    if ($pieces[0] !== 'App' || $typeAt === null || in_array($pieces[1], NO_SUBJECTS, true) || isUsedInItsSubject($class, $texts, $root)) {
        return null;
    }

    $subjects = usingSubjects($class, $texts, $root);

    if (count($subjects) === 1) {
        return implode('\\', ['App', $subjects[0], ...array_slice($pieces, $typeAt)]);
    }

    return null;
}

/**
 * The subjects of app whose files name the class, ways in and wiring left out.
 *
 * @param  array<string, string>  $texts
 * @return list<string>
 */
function usingSubjects(string $class, array $texts, string $root): array
{
    $pieces = explode('\\', $class);
    $subjectPath = $root.'/app/'.implode('/', array_slice($pieces, 1)).'.php';
    $word = '/\\b'.preg_quote(end($pieces), '/').'\\b/';
    $subjects = [];

    foreach ($texts as $path => $text) {
        $location = explode('/', substr($path, strlen("{$root}/app/")));
        $subject = count($location) > 1 ? $location[0] : '';

        if ($path !== $subjectPath && ! in_array($subject, NO_SUBJECTS, true) && preg_match($word, $text) === 1) {
            $subjects[$subject] = true;
        }
    }

    return array_keys($subjects);
}

/**
 * Whether a file of the class's own subject, other than its own, names it: a class of the same subject needs no import.
 *
 * @param  array<string, string>  $texts
 */
/**
 * Whether the class sits in a folder whose classes stay where they are.
 */
function hasFixedHome(string $class): bool
{
    $namespace = substr($class, 0, (int) strrpos($class, '\\'));

    return in_array($namespace, FIXED_HOMES, true);
}

function isUsedInItsSubject(string $class, array $texts, string $root): bool
{
    $pieces = explode('\\', $class);
    $folder = "{$root}/app/{$pieces[1]}/";
    $subjectPath = $root.'/app/'.implode('/', array_slice($pieces, 1)).'.php';
    $word = '/\\b'.preg_quote(end($pieces), '/').'\\b/';

    foreach ($texts as $path => $text) {
        if ($path !== $subjectPath && str_starts_with($path, $folder) && preg_match($word, $text) === 1) {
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
        foreach (glob("{$child}/*.php") ?: [] as $file) {
            $suffix = str_replace('/', '\\', substr($file, strlen($folder), -4));
            $lines[] = "{$oldNamespace}{$suffix} {$newNamespace}{$suffix} # nest {$relative} in {$target}";
        }
    }

    return $lines;
}

/** @return list<string> */
function groupsIn(string $folder, bool $isListing, string $root): array
{
    $loose = glob("{$folder}/*.php") ?: [];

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
    $finder = new NodeFinder();

    foreach ($loose as $index => $file) {
        $class = $names[$index];
        $references = classReferences($finder, $file);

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

/** @return array<string, true> */
function classReferences(NodeFinder $finder, string $file): array
{
    $references = [];
    $tree = parsedOnce($file, (string) file_get_contents($file));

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

    foreach (glob("{$folder}/*", GLOB_ONLYDIR) ?: [] as $child) {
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
