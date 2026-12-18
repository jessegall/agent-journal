<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Models;

use Override;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\ModelClassReader;
use Tests\Architecture\Support\SequenceNumberReader;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\Models\SequenceNumberWriter;

/**
 * A model that works out the next number or place of a column itself, from NumberAllocator or from the highest value
 * plus one, where its class declares the column with #[SequenceNumber]. Each fault is "line<TAB>Class numbers column by
 * hand".
 *
 * @extends CodeValidator<string>
 */
final readonly class SequenceNumberValidator extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'sequence-numbers:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $faults = [];

        foreach (ModelClassReader::in($file) as $class) {
            foreach (SequenceNumberReader::assignmentsIn($class) as $assignment) {
                $line = $assignment->statement->getStartLine();

                $faults[] = "{$line}\t{$class->name} numbers {$assignment->column} by hand";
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
        return "A model declares the column it numbers with #[SequenceNumber('column')], counted under its root for a child "
            .'model, and never works the number out itself: php tools/refactor sequence-numbers --apply';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fixingTool(): RefactorTool
    {
        return new SequenceNumberWriter();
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
                        'a number from the sequence, nextAmong or the highest plus one is found; a plain value is not',
                        [
                            'tests/Fixtures/SequenceNumbers/Bookcase.php',
                            'tests/Fixtures/SequenceNumbers/Shelf.php',
                            'tests/Fixtures/SequenceNumbers/ShelfCounter.php',
                        ],
                        [
                            "20\tBookcase numbers number by hand",
                            "24\tShelf numbers number by hand",
                            "25\tShelf numbers place by hand",
                        ],
                        [],
                    ),
                    new FixtureCase(
                        'a place whose local the model reads again is found, and the tool leaves it for a hand fix',
                        [
                            'tests/Fixtures/SequenceNumbers/Bracket.php',
                        ],
                        [
                            "23\tBracket numbers position by hand",
                        ],
                        [
                            "23\tBracket numbers position by hand",
                        ],
                    ),
                ];
            }
        };
    }
}
