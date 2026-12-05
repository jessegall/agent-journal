<?php

declare(strict_types=1);

/**
 * Finds a public method of an Eloquent model only tests call, by name, string, relation or scope, which keeps a second
 * copy of a model's behaviour alive; Laravel's own Model methods are left out.
 *
 *   php tools/refactoring/test-only-methods.php
 *       prints "file:line<TAB>Model::method" for each such method and fails while there is one that
 *       tools/refactoring/naming/test-only-model-methods.txt does not list yet; that list holds the methods already known, each
 *       waiting for its own decision, so only a new one fails.
 */

use App\Support\Reflection\Reflector;
use Illuminate\Database\Eloquent\Model;
use PhpParser\Node;

$root = dirname(__DIR__, 2);

require_once $root.'/vendor/autoload.php';
require_once __DIR__.'/models.php';
require_once __DIR__.'/php-parse.php';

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
    $domains = array_map(fn (string $path) => substr($path, strlen($root) + 1), glob("{$root}/domain/*") ?: []);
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
 * The public methods of one file's models that are their own, not a method PHP names itself or one every model has, as
 * [line, model, method].
 *
 * @param  list<Node>  $tree
 * @return list<array{int, string, string}>
 */
function modelOwnMethodsIn(string $file, string $code, array $tree): array
{
    $methods = [];

    foreach (modelsIn($tree) as $class) {
        foreach ($class->getMethods() as $method) {
            $name = $method->name->toString();
            $isDeclaredByModel = ! str_starts_with($name, '__') && ! Reflector::of(Model::class)->hasMethod($name);

            if ($method->isPublic() && $isDeclaredByModel) {
                $methods[] = [
                    $method->getStartLine(),
                    (string) $class->name,
                    $name,
                ];
            }
        }
    }

    return $methods;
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
 * The model methods only the tests name, as "file:line<TAB>Model::method", leaving out those known to be kept.
 *
 * @param  array<string, list<array{int, string, string}>>  $methodsByFile
 * @param  array<string, true>  $applicationNames
 * @param  array<string, true>  $testNames
 * @param  list<string>  $known
 * @return list<string>
 */
function testOnlyMethodFaults(array $methodsByFile, array $applicationNames, array $testNames, array $known): array
{
    $faults = [];

    foreach ($methodsByFile as $file => $methods) {
        foreach ($methods as [$line, $model, $method]) {
            $isTestOnly = ! isNamedAmong($applicationNames, $method) && isNamedAmong($testNames, $method);

            if ($isTestOnly && ! in_array("{$model}::{$method}", $known, true)) {
                $faults[] = "{$file}:{$line}\t{$model}::{$method}";
            }
        }
    }

    return $faults;
}

/**
 * The methods kept on purpose although only the tests name them, as Model::method.
 *
 * @return list<string>
 */
function knownTestOnlyMethods(string $root): array
{
    $knownFile = "{$root}/tools/refactoring/naming/test-only-model-methods.txt";

    if (is_file($knownFile)) {
        return array_values(array_filter(array_map(trim(...), file($knownFile) ?: [])));
    }

    return [];
}

/**
 * Every name the files under the folders mention, as a set.
 *
 * @param  list<string>  $folders
 * @return array<string, true>
 */
function namesUnder(string $root, array $folders): array
{
    $names = [];

    foreach ($folders as $folder) {
        if (! file_exists("{$root}/{$folder}")) {
            continue;
        }

        foreach (phpFiles("{$root}/{$folder}") as $file) {
            foreach (namedMembersIn($file, (string) file_get_contents($file), []) as $name) {
                $names[$name] = true;
            }
        }
    }

    return $names;
}

function runTestOnlyMethods(string $root): int
{
    $folders = testOnlyFolders($root);
    $methodsByFile = [];

    foreach ($folders['code'] as $folder) {
        foreach (phpFiles("{$root}/{$folder}") as $file) {
            $code = (string) file_get_contents($file);
            $relative = substr($file, strlen($root) + 1);
            $methodsByFile[$relative] = modelOwnMethodsIn($file, $code, parsedOnce($file, $code));
        }
    }

    $applicationNames = namesUnder($root, $folders['application']);
    $testNames = namesUnder($root, $folders['tests']);
    $faults = testOnlyMethodFaults($methodsByFile, $applicationNames, $testNames, knownTestOnlyMethods($root));
    echo implode('', array_map(fn (string $fault) => $fault."\n", $faults));

    if ($faults === []) {
        return 0;
    }

    return 1;
}

// Run as a command, not when another tool loads these functions.
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    exit(runTestOnlyMethods($root));
}
