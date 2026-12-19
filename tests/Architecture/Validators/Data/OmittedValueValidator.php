<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Data;

use Override;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\OmittedValueFinder;
use Tests\Architecture\Support\ProjectNameReader;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\Data\OmittedValueRemover;

/**
 * A value of a Data class written out where leaving it out gives the same: an item of ::from([...]) that is none, an
 * empty list or false, and a default of one that no new needs. An empty list or false stays the default of a Data that
 * comes in, through a command or a request, as that default says the field may be left out. Each finding is
 * "path:line<TAB>Class::$value is given what it gets when left out" or "... needs no default".
 *
 * @phpstan-import-type Fact from OmittedValueFinder
 *
 * @extends CodeValidator<Fact>
 */
final readonly class OmittedValueValidator extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'omitted-values:1';
    }

    /**
     * The code and its tests, since a new in a test may need a default too.
     */
    #[Override]
    public function paths(): array
    {
        return self::codeWithTests();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        return OmittedValueFinder::factsIn($file->statements);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function validate(array $facts): array
    {
        $omitted = new OmittedValueFinder($facts);
        $findings = [];

        foreach ($omitted->items() as [$path, $line, $value]) {
            $findings[] = ProjectNameReader::projectPath($path, base_path()).":{$line}\t{$value} is given what it gets when left out";
        }

        foreach ($omitted->defaults() as [$path, $line, $value]) {
            $findings[] = ProjectNameReader::projectPath($path, base_path()).":{$line}\t{$value} needs no default";
        }

        sort($findings);

        return $findings;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Leave the value out: ::from() gives none, an empty list or false itself. Fix them all with '
            .'php tools/refactor omitted-values --apply.';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fixingTool(): RefactorTool
    {
        return new OmittedValueRemover();
    }

    // ----------[ Tests ]----------

    /**
     * An item and a default that say what a left-out value gets are found; one a new needs, one of a Data that comes in
     * and one that differs are not.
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
                        'an item and a default that say what a left-out value gets are found, and the ones that are needed are not',
                        ['tests/Fixtures/OmittedValues'],
                        [
                            "tests/Fixtures/OmittedValues/LampData.php:28\tTests\\Fixtures\\OmittedValues\\LampData::\$colours needs no default",
                            "tests/Fixtures/OmittedValues/LampData.php:29\tTests\\Fixtures\\OmittedValues\\LampData::\$isLit needs no default",
                            "tests/Fixtures/OmittedValues/LampShop.php:21\tTests\\Fixtures\\OmittedValues\\LampData::\$shade is given what it gets when left out",
                            "tests/Fixtures/OmittedValues/LampShop.php:22\tTests\\Fixtures\\OmittedValues\\LampData::\$colours is given what it gets when left out",
                            "tests/Fixtures/OmittedValues/LampShop.php:23\tTests\\Fixtures\\OmittedValues\\LampData::\$isLit is given what it gets when left out",
                            "tests/Fixtures/OmittedValues/LampShop.php:25\tTests\\Fixtures\\OmittedValues\\LampData::\$room is given what it gets when left out",
                            "tests/Fixtures/OmittedValues/LampShop.php:45\tTests\\Fixtures\\OmittedValues\\LampData::\$colours is given what it gets when left out",
                            "tests/Fixtures/OmittedValues/UpdateLampData.php:21\tTests\\Fixtures\\OmittedValues\\UpdateLampData::\$shade needs no default",
                        ],
                    ),
                ];
            }
        };
    }
}
