<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Models;

use Override;
use PhpParser\Node\Stmt\Class_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\EnumColumnValueReader;
use Tests\Architecture\Support\ModelClassReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\Models\EnumColumnValueWriter;

/**
 * A model that gives a column cast to an enum the stored value of a case (Enum::Case->value) or a literal, in its
 * $attributes or an assignment, where the case itself belongs. Each fault is "line<TAB>Class gives column a value".
 *
 * @extends CodeValidator<string>
 */
final readonly class EnumColumnValueValidator extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'enum-column-values:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $faults = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            if (! ModelClassReader::isModel($class)) {
                continue;
            }

            $name = $class->name?->toString() ?? '';

            foreach (EnumColumnValueReader::storedValuesOf($class) as [$value, $column, $cast]) {
                $isEnum = $file->reflectorOf($cast)->map(static fn ($reflector): bool => $reflector->isEnum())->getOrElse(false);

                if ($isEnum) {
                    $faults[] = "{$value->getStartLine()}\t{$name} gives {$column} a stored value, not its case";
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
        return 'A column cast to an enum takes the case itself: php tools/refactor enum-column-values --apply';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fixingTool(): RefactorTool
    {
        return new EnumColumnValueWriter();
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
                        'a case value and a literal given to an enum column are found; a case and a text column are not',
                        [
                            'tests/Fixtures/EnumColumnValues',
                        ],
                        [
                            "19\tShelf gives state a stored value, not its case",
                            "25\tShelf gives state a stored value, not its case",
                            "36\tShelf gives state a stored value, not its case",
                        ],
                        [],
                    ),
                ];
            }
        };
    }
}
