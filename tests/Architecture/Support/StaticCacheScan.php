<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\ArrayDimFetch;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\AssignOp;
use PhpParser\Node\Expr\AssignRef;
use PhpParser\Node\Expr\PostDec;
use PhpParser\Node\Expr\PostInc;
use PhpParser\Node\Expr\PreDec;
use PhpParser\Node\Expr\PreInc;
use PhpParser\Node\Expr\StaticPropertyFetch;
use PhpParser\Node\Stmt\Static_;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Architecture\Engine\FixtureCase;

/**
 * The places that keep state in static memory, which a long-running worker carries from one request and user to the
 * next: a static variable inside a function, and a static property written after its declaration. Constants and a
 * static property only declared with its value are left alone.
 *
 * @extends ArchitectureValidator<array{line: int, fault: string}>
 */
final readonly class StaticCacheScan extends ArchitectureValidator
{
    public function key(): string
    {
        return 'static-cache-1';
    }

    public function collect(ParsedFile $file): array
    {
        $results = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Static_::class) as $static) {
            $results[] = ['line' => $static->getStartLine(), 'fault' => 'a static variable in a function: keep it in a scoped binding'];
        }

        foreach (NodeIndex::find($file->statements, self::writesStaticProperty(...)) as $write) {
            $results[] = ['line' => $write->getStartLine(), 'fault' => 'a static property written: keep the value in a scoped binding'];
        }

        return $results;
    }

    private static function writesStaticProperty(Node $node): bool
    {
        $target = match (true) {
            $node instanceof Assign, $node instanceof AssignOp, $node instanceof AssignRef => $node->var,
            $node instanceof PreInc, $node instanceof PreDec, $node instanceof PostInc, $node instanceof PostDec => $node->var,
            default => null,
        };

        return $target !== null && self::isStaticProperty($target);
    }

    /**
     * A static property, or an entry of one: self::$cache and self::$cache[$key] both write it.
     */
    private static function isStaticProperty(Expr $target): bool
    {
        while ($target instanceof ArrayDimFetch) {
            $target = $target->var;
        }

        return $target instanceof StaticPropertyFetch;
    }
    /**
     * @return list<FixtureCase>
     */
    public function fixtureCases(): array
    {
        return [new FixtureCase('nothing of the project keeps state in static memory', ['tests/Fixtures/StaticCache'], [['line' => 23, 'fault' => 'a static variable in a function: keep it in a scoped binding'], ['line' => 25, 'fault' => 'a static property written: keep the value in a scoped binding'], ['line' => 27, 'fault' => 'a static property written: keep the value in a scoped binding']]), new FixtureCase('a static variable and each static property write are listed and a constant is not', ['tests/Fixtures/StaticCache'], [['line' => 23, 'fault' => 'a static variable in a function: keep it in a scoped binding'], ['line' => 25, 'fault' => 'a static property written: keep the value in a scoped binding'], ['line' => 27, 'fault' => 'a static property written: keep the value in a scoped binding']])];
    }
}
