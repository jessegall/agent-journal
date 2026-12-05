<?php

declare(strict_types=1);

/**
 * Lists the JSON a model or an Eloquent cast writes or reads by hand, which belongs to a Laravel Data cast instead. A
 * method marked #[DecodesAnyJson] is left to JsonIntoDataTest's list, and JSON handed straight to hash() is a digest.
 *
 *   php tools/refactoring/column-json.php app domain
 *       prints "file:line<TAB>..." for each such call, and fails while there is one.
 */

use PhpParser\Node;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\NodeFinder;

require_once dirname(__DIR__, 2).'/vendor/autoload.php';
require_once __DIR__.'/models.php';
require_once __DIR__.'/php-parse.php';

/** The contract of a class that casts a column. */
const CAST_CONTRACT = 'CastsAttributes';

/**
 * The places one file's models and casts write or read JSON by hand, as "line<TAB>fault"; a domain's tests are left out.
 *
 * @param  list<Node>  $nodes
 * @return list<string>
 */
function columnJsonFaultsIn(string $file, string $code, array $nodes): array
{
    if (preg_match('#(^|/)domain/[^/]+/tests/#', $file) === 1) {
        return [];
    }

    $finder = new NodeFinder();
    $faults = [];

    foreach ($finder->findInstanceOf($nodes, Class_::class) as $class) {
        if (! keepsColumns($class)) {
            continue;
        }

        foreach ($class->getMethods() as $method) {
            if (decodesAnyJson($method)) {
                continue;
            }

            $digests = digestedJson($finder, $method);

            foreach ($finder->find($method, fn (Node $node) => isJsonCall($node)) as $call) {
                if (in_array($call, $digests, true)) {
                    continue;
                }

                $faults[] = "{$call->getStartLine()}\t{$class->name}::{$method->name} writes or reads "
                    .'JSON by hand: cast the column to its Data class and let Laravel Data do it';
            }
        }
    }

    return $faults;
}

/**
 * @param  list<string>  $paths
 */
function runColumnJson(array $paths): void
{
    $faults = [];

    foreach ($paths as $path) {
        foreach (phpFiles($path) as $file) {
            $code = (string) file_get_contents($file);

            foreach (columnJsonFaultsIn($file, $code, parsedOnce($file, $code)) as $fault) {
                $faults[] = "{$file}:{$fault}";
            }
        }
    }

    echo implode('', array_map(fn (string $fault) => $fault."\n", $faults));
    exit($faults === [] ? 0 : 1);
}

/**
 * Whether the class is a model or implements an Eloquent cast.
 */
function keepsColumns(Class_ $class): bool
{
    $contracts = array_map(fn (Node\Name $name) => $name->getLast(), $class->implements);

    return isModel($class) || in_array(CAST_CONTRACT, $contracts, true);
}

function decodesAnyJson(ClassMethod $method): bool
{
    foreach ($method->attrGroups as $group) {
        foreach ($group->attrs as $attribute) {
            if ($attribute->name->getLast() === 'DecodesAnyJson') {
                return true;
            }
        }
    }

    return false;
}

/**
 * The JSON calls of the method that only make a digest: handed to hash(), straight or through a local variable.
 *
 * @return list<Node>
 */
function digestedJson(NodeFinder $finder, ClassMethod $method): array
{
    $digests = [];
    $hashedNames = [];

    foreach ($finder->find($method, fn (Node $node) => $node instanceof FuncCall && $node->name instanceof Node\Name
        && $node->name->getLast() === 'hash') as $hash) {
        foreach ($hash->getArgs() as $argument) {
            if (isJsonCall($argument->value)) {
                $digests[] = $argument->value;
            }

            if ($argument->value instanceof Variable && is_string($argument->value->name)) {
                $hashedNames[] = $argument->value->name;
            }
        }
    }

    foreach ($finder->findInstanceOf($method, Assign::class) as $assign) {
        $isHashedLocal = $assign->var instanceof Variable && in_array($assign->var->name, $hashedNames, true);

        if ($isHashedLocal && isJsonCall($assign->expr)) {
            $digests[] = $assign->expr;
        }
    }

    return $digests;
}

function isJsonCall(Node $node): bool
{
    return $node instanceof FuncCall && $node->name instanceof Node\Name
        && in_array($node->name->getLast(), ['json_encode', 'json_decode'], true);
}

// Run as a command, not when another tool loads these functions.
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    runColumnJson(array_slice($argv, 1));
}
