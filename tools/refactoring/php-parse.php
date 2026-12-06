<?php

declare(strict_types=1);

/**
 * The one funnel every PHP parse of the refactoring tools goes through: a file is read once per run, from the tree
 * ParsedTreeCache keeps for the tests too, and a second read of it stops the run.
 */

use PhpParser\Node;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitor\NameResolver;
use Tests\Support\ScanCache\ParsedTreeCache;

/**
 * @return list<Node>
 */
function parsedOnce(string $file, string $code): array
{
    static $parsed = [];

    if (isset($parsed[$file])) {
        throw new LogicException("{$file} would be parsed a second time; a run works on its one parse of each file.");
    }

    $parsed[$file] = true;

    return toolTree($file, $code);
}

/**
 * The file's tree as the tools read it: each declaration learns its full name, and no name in the tree is changed.
 *
 * @return list<Node>
 */
function toolTree(string $file, string $code): array
{
    $traverser = new NodeTraverser(new NameResolver(null, ['replaceNodes' => false]));

    return array_values($traverser->traverse(ParsedTreeCache::raw($file, $code)));
}
