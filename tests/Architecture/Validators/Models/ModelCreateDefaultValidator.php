<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Models;

use Override;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Identifier;
use PhpParser\Node\Stmt\Class_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\Models\ModelAttributeDefaultWriter;

/**
 * A model whose static create() sets a column of the new row to a fixed value (a text, a number, a switch, an empty
 * list), which belongs in the model's $attributes as its default. Each fault is "line<TAB>Class sets column in create".
 *
 * @extends CodeValidator<string>
 */
final readonly class ModelCreateDefaultValidator extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'model-create-defaults:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $faults = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            $name = $class->name?->toString() ?? '';

            foreach (ModelAttributeDefaultWriter::fixedDefaultsOf($class) as $statement) {
                $assign = $statement->expr;

                $column = $assign instanceof Assign && $assign->var instanceof PropertyFetch && $assign->var->name instanceof Identifier
                    ? $assign->var->name->toString()
                    : '';

                $faults[] = "{$statement->getStartLine()}\t{$name} sets {$column} in create";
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
        return 'Make these values defaults in the model\'s $attributes: php tools/refactor model-attribute-defaults --apply';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fixingTool(): RefactorTool
    {
        return new ModelAttributeDefaultWriter();
    }

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say: none written yet.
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
                        'fixed values set in create are found, also beside declared defaults; a given value and an enum case are not',
                        [
                            'tests/Fixtures/ModelCreateDefaultValidator',
                        ],
                        [
                            "28\tCrate sets count in create",
                            "29\tCrate sets size in create",
                            "21\tShelf sets note in create",
                            "22\tShelf sets isLocked in create",
                        ],
                        [
                            "29\tCrate sets size in create",
                        ],
                    ),
                ];
            }
        };
    }
}
