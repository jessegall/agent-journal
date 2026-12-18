<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Models;

use Override;
use PhpParser\Node\Identifier;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\ModelClassReader;
use Tests\Architecture\Support\RelationConditionReader;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\Models\RelationScopeWriter;

/**
 * A model's relation that chains a builder condition on the related records, such as ->where('status', ...), where it
 * calls a scope of the related model. Each fault is "line<TAB>Model::relation chains condition".
 *
 * @extends CodeValidator<string>
 */
final readonly class RelationConditionValidator extends CodeValidator
{
    /**
     * The first words of the builder's own conditions and orderings.
     */
    private const array BUILDER_WORDS = [
        'where',
        'orWhere',
        'orderBy',
        'having',
        'groupBy',
        'join',
    ];

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'relation-conditions:2';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $faults = [];

        foreach (ModelClassReader::in($file) as $model) {
            foreach (RelationConditionReader::relationsIn($model) as $relation) {
                foreach ($relation['conditions'] as $condition) {
                    $name = $condition->name instanceof Identifier ? $condition->name : null;

                    if ($name !== null && self::isBuilderCondition($name->toString())) {
                        $faults[] = "{$name->getStartLine()}\t{$model->name}::{$relation['method']->name} chains {$name}";
                    }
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
        return 'A relation calls the scopes of the related model, never where or another builder condition: '
            .'php tools/refactor relation-scopes scope-stubs relation-api --apply';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fixingTool(): RefactorTool
    {
        return new RelationScopeWriter();
    }

    /**
     * Whether the call is a builder condition rather than a scope: where, orWhere, orderBy and their forms; latest,
     * oldest, limit and whereKey are the builder's own, which a relation calls as they are.
     */
    private static function isBuilderCondition(string $name): bool
    {
        return $name !== 'whereKey' && array_any(self::BUILDER_WORDS, static fn (string $word): bool => str_starts_with($name, $word));
    }

    // ----------[ Tests ]----------

    /**
     * Its fixtures.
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
                        'a relation that chains where is found; one that calls a scope is not',
                        [
                            'tests/Fixtures/RelationConditions',
                        ],
                        [
                            "21\tShelf::lentBooksOf chains where",
                            "22\tShelf::lentBooksOf chains where",
                            "38\tShelf::lentBooksAmong chains where",
                        ],
                        [
                            "21\tShelf::lentBooksOf chains where",
                            "22\tShelf::lentBooksOf chains where",
                            "38\tShelf::lentBooksAmong chains where",
                        ],
                    ),
                ];
            }
        };
    }
}
