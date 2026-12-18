<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Models;

use Override;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\JoinedCastReader;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\Models\CastClassWriter;

/**
 * A cast joined into a string with the class it takes, OptionCast::class.':'.Data::class, where ClearableOption::asCast(...) or
 * DataCollection::asCast(...) names it. Each fault is "line<TAB>Cast".
 *
 * @extends CodeValidator<string>
 */
final readonly class JoinedCastValidator extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'joined-casts:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $faults = [];

        foreach (JoinedCastReader::castsIn($file->statements) as [$join, $cast]) {
            $faults[] = "{$join->getStartLine()}\t{$cast}";
        }

        return $faults;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Name a cast with its class through asCast(): Option::asCast(Data::class), DataCollection::asCast(Data::class): '
            .'php tools/refactor cast-classes --apply';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fixingTool(): RefactorTool
    {
        return new CastClassWriter();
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
                        'a cast joined with its class is found; one named through asCast() is not',
                        [
                            'tests/Fixtures/CastClasses',
                        ],
                        [
                            "26\tOptionCast",
                            "27\tDataCollection",
                        ],
                        [],
                    ),
                ];
            }
        };
    }
}
