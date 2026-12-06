<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node\Expr\ArrowFunction;
use PhpParser\Node\Expr\BooleanNot;
use PhpParser\Node\Expr\CallLike;
use PhpParser\Node\Expr\Closure;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\NullsafeMethodCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Return_;
use PhpParser\NodeFinder;
use Tests\Support\ScanCache\FileScan;
use Tests\Support\ScanCache\ParsedFile;

/** @implements FileScan<int> */
final readonly class NegatedFilterScan implements FileScan
{
    public function key(): string
    {
        return self::class;
    }

    public function resultsIn(ParsedFile $file): array
    {
        $matches = new NodeFinder()->findInstanceOf($file->statements, CallLike::class);
        $findings = array_filter($matches, self::negates(...));

        return array_values(array_map(fn (CallLike $call) => $call->getStartLine(), $findings));
    }

    private static function negates(CallLike $call): bool
    {
        if ($call->isFirstClassCallable()) {
            return false;
        }

        $position = self::predicatePosition($call);
        $argument = $position >= 0 ? ($call->getArgs()[$position]->value ?? null) : null;

        if ($argument instanceof ArrowFunction) {
            return $argument->expr instanceof BooleanNot;
        }

        return $argument instanceof Closure
            && count($argument->stmts) === 1
            && $argument->stmts[0] instanceof Return_
            && $argument->stmts[0]->expr instanceof BooleanNot;
    }

    private static function predicatePosition(CallLike $call): int
    {
        if ($call instanceof FuncCall && $call->name instanceof Name && $call->name->toLowerString() === 'array_filter') {
            return 1;
        }

        if (($call instanceof MethodCall || $call instanceof NullsafeMethodCall)
            && $call->name instanceof Identifier && $call->name->toLowerString() === 'filter') {
            return 0;
        }

        return -1;
    }
}
