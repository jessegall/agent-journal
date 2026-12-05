<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Support\Reflection\Reflector;
use PhpParser\Node;
use PhpParser\Node\Expr\BooleanNot;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Stmt\Continue_;
use PhpParser\Node\Stmt\Foreach_;
use PhpParser\Node\Stmt\If_;
use PhpParser\NodeFinder;
use Tests\Support\ScanCache\FileScan;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Finds loops that skip registered class names based on a type check.
 *
 * @implements FileScan<array{line: int}>
 */
final readonly class ReadTimeTypeCheckScan implements FileScan
{
    private const array TYPE_CHECKS = ['is_subclass_of', 'is_a'];

    public function key(): string
    {
        return 'read-time-type-check-3';
    }

    public function resultsIn(ParsedFile $file): array
    {
        $results = [];

        foreach (new NodeFinder()->findInstanceOf($file->statements, Foreach_::class) as $loop) {
            $first = $loop->stmts[0] ?? null;

            $entry = $loop->valueVar;

            if ($first instanceof If_ && $entry instanceof Variable && self::skipsOnType($first, $entry)) {
                $results[] = ['line' => $first->getStartLine()];
            }
        }

        return $results;
    }

    private static function skipsOnType(If_ $check, Variable $entry): bool
    {
        $skips = count($check->stmts) === 1 && $check->stmts[0] instanceof Continue_;
        $condition = $check->cond instanceof BooleanNot ? $check->cond->expr : $check->cond;

        return $skips && self::checksTypeOf($condition, $entry);
    }

    private static function checksTypeOf(Node $condition, Variable $entry): bool
    {
        if (! $condition instanceof FuncCall && ! $condition instanceof StaticCall) {
            return false;
        }

        $checked = $condition->args[0]->value ?? null;

        return $checked instanceof Variable && $checked->name === $entry->name && self::isTypeCheck($condition);
    }

    private static function isTypeCheck(FuncCall|StaticCall $condition): bool
    {
        if ($condition instanceof FuncCall) {
            return $condition->name instanceof Node\Name
                && in_array($condition->name->toString(), self::TYPE_CHECKS, true);
        }

        return $condition->class instanceof Node\Name
            && $condition->class->toString() === Reflector::class
            && $condition->name instanceof Node\Identifier
            && in_array($condition->name->toString(), ['extendsType', 'matchesType'], true);
    }
}
