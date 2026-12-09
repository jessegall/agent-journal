<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Name;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Support\ScanCache\ParsedTreeCache;

/**
 * Where a file makes a PHP parser of its own, as "<path>:<line>", so a tree is made only by ParsedTreeCache.
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class ParserMakingScan extends ArchitectureValidator
{
    public function key(): string
    {
        return 'parser-making-1';
    }

    public function collect(ParsedFile $file): array
    {
        $makings = NodeIndex::find(
            $file->statements,
            fn ($node) => $node instanceof New_ && $node->class instanceof Name
                && $node->class->toString() === 'PhpParser\\ParserFactory',
        );

        return array_map(fn (Node $making) => "{$file->path}:{$making->getStartLine()}", $makings);
    }
}
