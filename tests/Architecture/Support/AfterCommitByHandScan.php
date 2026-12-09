<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Bus\Concerns\InteractsWithBus;
use App\Bus\Results\AfterCommit;
use PhpParser\Node;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\ClassLike;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * The lines of a file that build an AfterCommit by hand, anywhere but in the InteractsWithBus trait and the bus's own
 * result classes, or ask a fact or a command to defer itself with ->afterCommit().
 *
 * @extends ArchitectureValidator<int>
 */
final readonly class AfterCommitByHandScan extends ArchitectureValidator
{
    public function key(): string
    {
        return 'after-commit-by-hand-3';
    }

    public function collect(ParsedFile $file): array
    {
        $lines = [];

        foreach (NodeIndex::find($file->statements, self::isByHand(...)) as $built) {
            if (! self::isInBusMachinery($built)) {
                $lines[] = $built->getStartLine();
            }
        }

        return $lines;
    }

    private static function isByHand(Node $node): bool
    {
        $buildsAfterCommit = $node instanceof New_ && $node->class instanceof Name && $node->class->toString() === AfterCommit::class;

        return $buildsAfterCommit || self::defersItself($node);
    }

    /**
     * Whether the node asks something other than the class itself to defer itself: $fact->afterCommit().
     */
    private static function defersItself(Node $node): bool
    {
        $isClassMethodCall = $node instanceof MethodCall && $node->var instanceof Variable && $node->var->name === 'this';

        return $node instanceof MethodCall
            && ! $isClassMethodCall
            && $node->name instanceof Identifier
            && $node->name->toString() === 'afterCommit'
            && $node->getArgs() === [];
    }

    private static function isInBusMachinery(Node $node): bool
    {
        $parent = $node->getAttribute('parent');

        while ($parent instanceof Node && ! $parent instanceof ClassLike) {
            $parent = $parent->getAttribute('parent');
        }

        $name = $parent instanceof ClassLike ? $parent->namespacedName?->toString() ?? '' : '';

        return $name === InteractsWithBus::class || str_starts_with($name, 'App\\Bus\\Results\\');
    }
}
