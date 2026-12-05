<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Bus\Results\AfterCommit;
use App\Bus\Results\DefersUntilCommit;
use PhpParser\Node;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\NodeFinder;
use Tests\Support\ScanCache\FileScan;
use Tests\Support\ScanCache\ParsedFile;

/**
 * The lines of a file that build an AfterCommit by hand, anywhere but in the DefersUntilCommit trait.
 *
 * @implements FileScan<int>
 */
final readonly class AfterCommitByHandScan implements FileScan
{
    public function key(): string
    {
        return 'after-commit-by-hand-1';
    }

    public function resultsIn(ParsedFile $file): array
    {
        $lines = [];

        foreach (new NodeFinder()->findInstanceOf($file->statements, New_::class) as $new) {
            $buildsAfterCommit = $new->class instanceof Name && $new->class->toString() === AfterCommit::class;

            if ($buildsAfterCommit && ! self::isInTheTrait($new)) {
                $lines[] = $new->getStartLine();
            }
        }

        return $lines;
    }

    private static function isInTheTrait(Node $node): bool
    {
        $parent = $node->getAttribute('parent');

        while ($parent instanceof Node && ! $parent instanceof ClassLike) {
            $parent = $parent->getAttribute('parent');
        }

        return $parent instanceof ClassLike && $parent->namespacedName?->toString() === DefersUntilCommit::class;
    }
}
