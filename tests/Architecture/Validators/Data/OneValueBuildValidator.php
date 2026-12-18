<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Data;

use Override;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\OneValueBuildReader;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\Data\OneValueMethodWriter;
use UnitEnum;

/**
 * A value class built from an array of one enum case or new object outside its own class, where a from<Type> maker
 * named after the value's class builds it from the value alone. Each fault is "line<TAB>Class::maker".
 *
 * @extends CodeValidator<string>
 */
final readonly class OneValueBuildValidator extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'one-value-builds:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $faults = [];

        foreach (OneValueBuildReader::buildsIn($file->statements, self::isEnum(...)) as $build) {
            $short = substr($build->builtClass, (int) strrpos($build->builtClass, '\\') + 1);

            $faults[] = "{$build->call->getStartLine()}\t{$short}::{$build->methodName()}";
        }

        return $faults;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Build a value class from its one value through a maker named after the value\'s class, '
            .'X::from(Status::Done) with X::fromStatus(): php tools/refactor one-value-methods --apply';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fixingTool(): RefactorTool
    {
        return new OneValueMethodWriter();
    }

    /**
     * Whether the class is an enum.
     */
    private static function isEnum(string $class): bool
    {
        return ParsedFile::extendsType($class, UnitEnum::class);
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
                        'a build from one enum case is found; one inside its class, from a text, from two values or from a variable is not',
                        [
                            'tests/Fixtures/OneValueBuilds',
                        ],
                        [
                            "15\tUpdateLampData::fromLampStatus",
                        ],
                        [],
                    ),
                ];
            }
        };
    }
}
