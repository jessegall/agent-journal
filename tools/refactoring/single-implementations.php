<?php

declare(strict_types=1);

/**
 * Lists the contracts exactly one class implements under another name: such a class carries the contract's name and
 * imports it with a Contract alias. A class of another owner than its contract, such as a domain filling a Core
 * contract, keeps a name of its own.
 *
 *   php tools/refactoring/single-implementations.php app domain
 *       prints "file:line<TAB>class <Class> is the only implementation of <Contract> ..." for each, and fails while
 *       there is one. Paths named with --contracts-of=<path> add contracts read from there, for a fixture.
 */

use PhpParser\Node;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\Enum_;
use PhpParser\Node\Stmt\Interface_;
use PhpParser\NodeFinder;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitor\NameResolver;

require_once dirname(__DIR__, 2).'/vendor/autoload.php';
require_once __DIR__.'/models.php';
require_once __DIR__.'/php-parse.php';

/**
 * The classes that are the only implementation of a contract and so carry its name, as "file:line<TAB>fault".
 *
 * @param  list<array{type: string, name: string, implements: list<string>, isAbstract: bool, file: string, line: int}>  $declarations
 * @return list<string>
 */
function singleImplementationFaults(array $declarations): array
{
    $contracts = [];
    $implementations = [];

    foreach ($declarations as $declaration) {
        if ($declaration['type'] === 'interface' && str_contains($declaration['name'], '\\Contracts\\')) {
            $contracts[$declaration['name']] = true;
        }

        foreach ($declaration['implements'] as $contract) {
            $implementations[$contract][] = $declaration;
        }
    }

    $faults = [];

    foreach (array_keys($contracts) as $contract) {
        $implementers = $implementations[$contract] ?? [];

        if (count($implementers) !== 1) {
            continue;
        }

        $only = $implementers[0];

        if ($only['type'] === 'interface' || $only['isAbstract'] || declaredShortName($only['name']) === declaredShortName($contract)) {
            continue;
        }

        // A class of another owner fills a contract its owner declares for others, so it says what it fills it with.
        if (! str_starts_with($only['name'], ownerOf($contract))) {
            continue;
        }

        // An event says what happened; the group it joins, however few join it, is no name for it.
        if (str_contains($only['name'], '\\Events\\')) {
            continue;
        }

        // A class that implements two contracts cannot carry both names; it keeps its own.
        $declaredContracts = array_filter($only['implements'], fn (string $named) => isset($contracts[$named]));

        if (count($declaredContracts) > 1) {
            continue;
        }

        $faults[] = "{$only['file']}:{$only['line']}\tclass ".declaredShortName($only['name']).' is the only implementation of '
            .$contract.': name it '.declaredShortName($contract).' and import the contract as '.declaredShortName($contract).'Contract';
    }

    sort($faults);

    return $faults;
}

/**
 * @param  list<string>  $paths
 */
function runSingleImplementations(array $paths): void
{
    $declarations = [];

    foreach ($paths as $path) {
        foreach (phpFiles($path) as $file) {
            $code = (string) file_get_contents($file);
            array_push($declarations, ...declarationsIn($file, $code, parsedOnce($file, $code)));
        }
    }

    $faults = singleImplementationFaults($declarations);
    echo implode('', array_map(fn (string $fault) => $fault."\n", $faults));
    exit($faults === [] ? 0 : 1);
}

/**
 * Every class, enum and interface of one file, with the interfaces each names in its implements list.
 *
 * @param  list<Node>  $tree
 * @return list<array{type: string, name: string, implements: list<string>, isAbstract: bool, file: string, line: int}>
 */
function declarationsIn(string $file, string $code, array $tree): array
{
    $nodes = new NodeTraverser(new NameResolver())->traverse($tree);
    $found = new NodeFinder()->find($nodes, fn (Node $node) => $node instanceof Class_
        || $node instanceof Enum_
        || $node instanceof Interface_);
    $declarations = [];

    foreach ($found as $node) {
        if ($node->namespacedName === null) {
            continue;
        }

        $declarations[] = [
            'type' => $node instanceof Interface_ ? 'interface' : 'class',
            'name' => $node->namespacedName->toString(),
            'implements' => implementedBy($node),
            'isAbstract' => $node instanceof Class_ && $node->isAbstract(),
            'file' => $file,
            'line' => $node->getStartLine(),
        ];
    }

    return $declarations;
}

/**
 * The interfaces a class or enum implements, or an interface extends: an interface that extends a contract counts as
 * one more way to implement it.
 *
 * @return list<string>
 */
function implementedBy(Class_|Enum_|Interface_ $node): array
{
    $named = $node instanceof Interface_ ? $node->extends : $node->implements;

    return array_map(fn (Node\Name $name) => $name->toString(), $named);
}

/**
 * The namespace that owns a contract: everything before its Contracts folder, such as App\\ or Domain\\Tasks\\.
 */
function ownerOf(string $contract): string
{
    return substr($contract, 0, (int) strpos($contract, '\\Contracts\\') + 1);
}

function declaredShortName(string $name): string
{
    $pieces = explode('\\', $name);

    return end($pieces);
}

// Run as a command, not when another tool loads these functions.
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    runSingleImplementations(array_slice($argv, 1));
}
