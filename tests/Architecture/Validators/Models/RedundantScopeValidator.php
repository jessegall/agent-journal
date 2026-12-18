<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Models;

use Override;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Param;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Expression;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\ScopeMethodReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\Models\RedundantScopeRemover;

/**
 * A model scope whose body only calls a method Eloquent's builder already has: whereKey, a where or whereIn on the
 * key, or ordering by created_at alone. Each fault is "line<TAB>Model::scope<TAB>builder method".
 *
 * @extends CodeValidator<string>
 */
final readonly class RedundantScopeValidator extends CodeValidator
{
    /**
     * The builder calls a scope may only repeat, by the builder method that already does it.
     */
    private const array KEY_CALLS = [
        'whereKey' => 'whereKey',
        'whereKeyNot' => 'whereKeyNot',
        'where' => 'whereKey',
        'whereIn' => 'whereKey',
        'latest' => 'latest',
        'oldest' => 'oldest',
        'orderByDesc' => 'latest',
        'orderBy' => 'oldest',
    ];

    /**
     * The columns a key or time call must name to repeat a builder method.
     */
    private const array REPEATED_COLUMNS = [
        'where' => 'id',
        'whereIn' => 'id',
        'orderByDesc' => 'created_at',
        'orderBy' => 'created_at',
    ];

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'redundant-scope:2';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $faults = [];

        foreach (NodeIndex::findInstanceOf($file->statements, ClassLike::class) as $type) {
            $typeName = $type->name === null ? 'class@anonymous' : $type->name->toString();

            foreach ($type->getMethods() as $method) {
                $builderMethod = self::builderMethodRepeatedBy($method);

                if ($builderMethod !== null) {
                    $faults[] = "{$method->getStartLine()}\t{$typeName}::{$method->name->toString()}\t{$builderMethod}";
                }
            }
        }

        return $faults;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Call the builder method the scope repeats, and remove the scope. Fix them all with '
            .'php tools/refactor redundant-scopes --apply';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fixingTool(): RefactorTool
    {
        return new RedundantScopeRemover();
    }

    /**
     * The builder method a scope only repeats; none for a scope that does more.
     *
     * @param  ClassMethod  $method
     * @return string|null
     */
    public static function builderMethodRepeatedBy(ClassMethod $method): string|null
    {
        $call = self::onlyQueryCallOf($method);
        $name = $call?->name instanceof Identifier ? $call->name->name : '';

        if ($call === null || ! isset(self::KEY_CALLS[$name])) {
            return null;
        }

        $arguments = $call->getArgs();
        $column = self::REPEATED_COLUMNS[$name] ?? null;
        $namesColumn = $column === null || self::isColumn($arguments[0] ?? null, $column);
        $values = $column === null ? $arguments : array_slice($arguments, 1);

        if ($namesColumn && count($values) <= 1 && array_all($values, self::isParameterOf(?, $method))) {
            return self::KEY_CALLS[$name];
        }

        return null;
    }

    /**
     * The one call a scope makes on its query, when its body is that call alone.
     */
    private static function onlyQueryCallOf(ClassMethod $method): MethodCall|null
    {
        $isScope = ScopeMethodReader::isMarkedScope($method);
        $statements = (array) $method->getStmts();
        $only = count($statements) === 1 && $statements[0] instanceof Expression ? $statements[0]->expr : null;
        $isOnQuery = $only instanceof MethodCall && $only->var instanceof Variable && $only->var->name === 'query';

        if ($isScope && $isOnQuery) {
            return $only;
        }

        return null;
    }

    /**
     * Whether the argument is a parameter of the scope, handed on as it came.
     */
    private static function isParameterOf(Arg $argument, ClassMethod $method): bool
    {
        $value = $argument->value;

        return $value instanceof Variable && array_any(
            $method->params,
            static fn (Param $parameter): bool => $parameter->var instanceof Variable && $parameter->var->name === $value->name,
        );
    }

    /**
     * Whether the argument is the column's name as a string.
     */
    private static function isColumn(Arg|null $argument, string $column): bool
    {
        return $argument?->value instanceof String_ && $argument->value->value === $column;
    }

    // ----------[ Tests ]----------

    /**
     * No scope only repeats a method Eloquent's builder already has.
     */
    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new FixtureCase(
                        'a scope that only repeats a key or time method is found; one that filters on more is not',
                        [
                            'tests/Fixtures/RedundantScopes',
                        ],
                        [
                            "13\tBook::withId\twhereKey",
                            "19\tBook::withIds\twhereKey",
                            "25\tBook::newestFirst\tlatest",
                        ],
                    ),
                ];
            }
        };
    }
}
