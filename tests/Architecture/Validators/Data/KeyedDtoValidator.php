<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Data;

use Override;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\KeyedBuildReader;
use Tests\Architecture\Support\ProjectNameReader;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\Data\KeyedDtoWriter;

/**
 * A Dto whose values the code writes itself is built with new, never with ::from() of an array it keys by hand. One
 * object handed to ::from(), and a Dto with a cast or an input name mapper, is left out.
 *
 * @phpstan-import-type ClassFact from HandBuiltValueValidator
 *
 * @extends CodeValidator<ClassFact|array{type: 'keyed', name: string, location: string}>
 */
final readonly class KeyedDtoValidator extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'keyed-dtos:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function codeFiles(): array
    {
        return [
            base_path('tests/Architecture/Support/KeyedBuildReader.php'),
            base_path('tests/Architecture/Validators/Data/HandBuiltValueValidator.php'),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $path = ProjectNameReader::projectPath($file->path, base_path());
        $facts = HandBuiltValueValidator::classFactsIn($file->statements);

        foreach (KeyedBuildReader::buildsIn($file->statements) as $build) {
            $facts[] = [
                'type' => 'keyed',
                'name' => KeyedBuildReader::classOf($build),
                'location' => "{$path}:{$build->getStartLine()}",
            ];
        }

        return $facts;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function validate(array $facts): array
    {
        $parents = [];
        $buildable = [];
        $builds = [];

        foreach (array_merge([], ...array_values($facts)) as $fact) {
            if ($fact['type'] === 'class') {
                $parents[$fact['name']] = $fact['parent'];

                $buildable[$fact['name']] = $fact['isBuildable'];
            } else {
                $builds[] = $fact;
            }
        }

        $findings = [];

        foreach ($builds as $build) {
            $isBuildable = $buildable[$build['name']] ?? false;

            if ($isBuildable && HandBuiltValueValidator::isDto($build['name'], $parents)) {
                $findings[] = "{$build['location']}\t{$build['name']}::from([...]) instead of new";
            }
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
        return 'Build the Dto with new and its values. Fix them with php tools/refactor keyed-dtos --apply';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fixingTool(): RefactorTool
    {
        return new KeyedDtoWriter();
    }

    // ----------[ Tests ]----------

    /**
     * A Dto built from keys written by hand is found; one built from an object, and a Data, is not.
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
                        'a Dto built from an array keyed by hand is found; one built from an object, and a Data, is not',
                        [
                            'tests/Fixtures/KeyedDtos',
                        ],
                        [
                            "tests/Fixtures/KeyedDtos/Workshop.php:17\tTests\\Fixtures\\KeyedDtos\\LampOrder::from([...]) instead of new",
                        ],
                    ),
                ];
            }
        };
    }
}
