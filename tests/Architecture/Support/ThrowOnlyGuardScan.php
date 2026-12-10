<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\Throw_;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Stmt;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Expression;
use PhpParser\Node\Stmt\Foreach_;
use PhpParser\Node\Stmt\If_;
use PhpParser\Node\Stmt\Return_;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Architecture\Engine\FixtureCase;

/**
 * The methods whose only purpose is to throw when something does not hold, yet are named require, ensure, check,
 * guard or refuse: such a method returns void, throws, and does nothing else, so it is named assert<What>.
 * Found by `Class::method`.
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class ThrowOnlyGuardScan extends ArchitectureValidator
{
    private const string GUARD_NAME = '/^(require|ensure|check|guard|refuse)[A-Z]/';

    public function key(): string
    {
        return 'throw-only-guards-2';
    }

    public function collect(ParsedFile $file): array
    {
        $found = [];

        foreach (NodeIndex::findInstanceOf($file->statements, ClassLike::class) as $type) {
            foreach ($type->getMethods() as $method) {
                if (self::isThrowOnlyGuard($method)) {
                    $found[] = sprintf('%s::%s', $type->namespacedName?->toString() ?? $type->name, $method->name);
                }
            }
        }

        return $found;
    }

    /**
     * Whether the method is named as a guard, returns void and its body only throws or returns.
     */
    public static function isThrowOnlyGuard(ClassMethod $method): bool
    {
        $returnsVoid = $method->returnType instanceof Identifier && $method->returnType->toLowerString() === 'void';
        $body = $method->stmts ?? [];
        $hasGuardName = self::regexMatch(self::GUARD_NAME, $method->name->toString()) === 1;

        return $hasGuardName && $returnsVoid && $body !== [] && self::doesOnlyThrow($body) && self::containsThrow($body);
    }

    /**
     * @param  array<Stmt>  $statements
     */
    private static function doesOnlyThrow(array $statements): bool
    {
        return array_all($statements, fn (Stmt $statement) => self::isThrowOnly($statement));
    }

    private static function isThrowOnly(Stmt $statement): bool
    {
        return match (true) {
            $statement instanceof Expression => $statement->expr instanceof Throw_ || self::setsLocal($statement->expr),
            $statement instanceof Return_ => $statement->expr === null,
            $statement instanceof If_ => self::hasThrowOnlyBranches($statement),
            $statement instanceof Foreach_ => self::doesOnlyThrow($statement->stmts),
            default => false,
        };
    }

    /**
     * Whether the expression only names a local value the guard's condition reads, which is no work of its own.
     */
    private static function setsLocal(Node $expression): bool
    {
        return $expression instanceof Assign && $expression->var instanceof Variable && $expression->var->name !== 'this';
    }

    private static function hasThrowOnlyBranches(If_ $branch): bool
    {
        $arms = [$branch->stmts, ...array_map(fn (Node $arm) => $arm->stmts, $branch->elseifs)];

        if ($branch->else !== null) {
            $arms[] = $branch->else->stmts;
        }

        return array_all($arms, fn (array $statements) => self::doesOnlyThrow($statements));
    }

    /**
     * @param  array<Stmt>  $statements
     */
    private static function containsThrow(array $statements): bool
    {
        return NodeIndex::findFirstInstanceOf($statements, Throw_::class) !== null;
    }
    /**
     * @return list<FixtureCase>
     */
    public function fixtureCases(): array
    {
        return [new FixtureCase('a throw only require is found and an assert and an replying validation pass', ['tests/Fixtures/ThrowOnlyGuards'], ['Tests\Fixtures\ThrowOnlyGuards\Gate::requireStarted', 'Tests\Fixtures\ThrowOnlyGuards\Gate::requireStartedNow'])];
    }
}
