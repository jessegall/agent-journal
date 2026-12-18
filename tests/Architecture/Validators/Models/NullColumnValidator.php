<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Models;

use Override;
use PhpParser\Node\Identifier;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\ModelClassReader;
use Tests\Architecture\Support\NullColumnReader;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\Models\OptionClearWriter;

/**
 * Null written to a model's Option column, where the column empties itself with clear(). Each fault is
 * "line<TAB>column".
 *
 * @extends CodeValidator<string>
 */
final readonly class NullColumnValidator extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'null-columns:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $faults = [];

        foreach (ModelClassReader::in($file) as $model) {
            foreach (NullColumnReader::writesIn($model) as [$statement, $column]) {
                $name = $column->name instanceof Identifier ? $column->name->toString() : '?';

                $faults[] = "{$statement->getStartLine()}\t{$name}";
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
        return 'An Option column is emptied with clear(), $this->folder->clear(), never set to null: '
            .'php tools/refactor option-clears --apply';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fixingTool(): RefactorTool
    {
        return new OptionClearWriter();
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
                        'null written to an Option column is found; null written to a plain column is not',
                        [
                            'tests/Fixtures/NullColumns',
                        ],
                        [
                            "18\tfolder",
                            "19\tremote",
                        ],
                        [],
                    ),
                ];
            }
        };
    }
}
