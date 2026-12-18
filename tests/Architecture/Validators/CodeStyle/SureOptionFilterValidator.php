<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\CodeStyle;

use Override;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\SureOptionFilterReader;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\CodeStyle\OptionConditionWriter;

/**
 * A returned Option of a value that is always there, filtered by a condition that never reads the value: it is an if
 * that returns Some of the value or None. Each fault is "line".
 *
 * @extends CodeValidator<string>
 */
final readonly class SureOptionFilterValidator extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'sure-option-filters:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $faults = [];

        foreach (SureOptionFilterReader::filtersIn($file->statements) as $filter) {
            $faults[] = (string) $filter->statement->getStartLine();
        }

        return $faults;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'An Option of a value that is always there, filtered by a condition that never reads it, is an if: '
            .'php tools/refactor option-conditions --apply';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fixingTool(): RefactorTool
    {
        return new OptionConditionWriter();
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
                        'a sure value filtered by a condition that never reads it is found; one that reads it, or a value that may be missing, is not',
                        [
                            'tests/Fixtures/SureOptionFilters',
                        ],
                        [
                            '26',
                            '34',
                        ],
                        [],
                    ),
                ];
            }
        };
    }
}
