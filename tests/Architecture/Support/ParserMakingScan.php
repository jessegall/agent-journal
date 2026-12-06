<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Name;
use PhpParser\NodeFinder;
use Tests\Support\ScanCache\FileScan;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Support\ScanCache\ParsedTreeCache;

/**
 * Where a file makes a PHP parser of its own, as "<path>:<line>", so a tree is made only by ParsedTreeCache.
 *
 * @implements FileScan<string>
 */
final readonly class ParserMakingScan implements FileScan
{
    public function key(): string
    {
        return 'parser-making-1';
    }

    public function resultsIn(ParsedFile $file): array
    {
        $makings = new NodeFinder()->find(
            $file->statements,
            fn ($node) => $node instanceof New_ && $node->class instanceof Name
                && $node->class->toString() === 'PhpParser\\ParserFactory',
        );

        return array_values(array_map(fn (Node $making) => "{$file->path}:{$making->getStartLine()}", $makings));
    }
}
