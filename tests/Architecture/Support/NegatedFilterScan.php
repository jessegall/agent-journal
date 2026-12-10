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
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Deprecated\Support\ScanCache\NodeIndex;
use Tests\Deprecated\Support\ScanCache\ParsedFile;

/** @extends ArchitectureValidator<int> */
final readonly class NegatedFilterScan extends ArchitectureValidator
{
    // ----------[ Rule ]----------

    public function key(): string
    {
        return self::class;
    }

    public function collect(ParsedFile $file): array
    {
        $matches = NodeIndex::findInstanceOf($file->statements, CallLike::class);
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

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say: none written yet.
     */
    public function tests(): ArchitectureValidatorTestCase
    {
        return new class($this) extends ArchitectureValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            public function fixtures(): array
            {
                return [new FixtureCase('a filter with a negated predicate is found', ['tests/Deprecated/Fixtures/NamedSteps/Filters.php'], [10, 11])];
            }
        };
    }
}
