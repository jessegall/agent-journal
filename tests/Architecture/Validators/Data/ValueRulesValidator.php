<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Data;

use Override;
use Spatie\LaravelData\Contracts\BaseData;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Validators\Pages\RulesMethodScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\ParsedFile;

/**
 * A value class says how its fields are checked with validation attributes on them, never with a rules() array; a
 * Data, Dto or Resource that declares rules() is kept as path:line.
 *
 * @extends CodeValidator<string>
 */
final readonly class ValueRulesValidator extends CodeValidator
{

    // ----------[ Rule ]----------

    #[Override]
    public function key(): string
    {
        return 'value-rules:1';
    }

    #[Override]
    public function codeFiles(): array
    {
        return [
            base_path('tests/Architecture/Validators/Pages/RulesMethodScan.php'),
        ];
    }

    #[Override]
    public function collect(ParsedFile $file): array
    {
        $declared = new RulesMethodScan()->collect($file);
        $locations = [];

        foreach ($declared as $finding) {
            [$class, $location] = explode('|', $finding, 2);

            if (ParsedFile::isExistingClass($class) && ParsedFile::extendsType($class, BaseData::class)) {
                $locations[] = $location;
            }
        }

        return $locations;
    }

    #[Override]
    public function message(): string
    {
        return 'Say the rule with a validation attribute; a rule no attribute says yet gets a new one.';
    }

    // ----------[ Tests ]----------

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
                    new FixtureCase('a value class with a rules method is listed and another class is not', [
                        'tests/Fixtures/ValueRules/RuledValue.php',
                        'tests/Fixtures/ValueRules',
                    ], ['tests/Fixtures/ValueRules/RuledValue.php:16']),
                ];
            }

            public function test_a_value_class_with_a_rules_method_is_listed_and_another_class_is_not(): void
            {
                $this->assertSame(
                    [
                        'tests/Fixtures/ValueRules/RuledValue.php:16',
                    ],
                    self::locationsIn([base_path('tests/Fixtures/ValueRules')]),
                );
            }

            public function test_no_value_of_the_project_declares_a_rules_method(): void
            {
                $found = self::locationsIn([app_path(), ...DomainFileReader::domainCode()]);

                $this->assertNoResults($found, CodeValidatorRegistry::messageOf(ValueRulesValidator::class));
            }

            /**
             * @param  list<string>  $folders
             * @return list<string>
             */
            private static function locationsIn(array $folders): array
            {
                $found = [];

                foreach (CodeValidatorRegistry::findingsInFolders(ValueRulesValidator::class, $folders) as $locations) {
                    array_push($found, ...$locations);
                }

                sort($found);

                return $found;
            }
        };
    }
}
