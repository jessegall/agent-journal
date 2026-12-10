<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Data;

use Spatie\LaravelData\Contracts\BaseData;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\RulesMethodScan;
use Tests\Deprecated\Support\ScanCache\DomainFileReader;
use Tests\Deprecated\Support\ScanCache\ParsedFile;

/**
 * A value class says how its fields are checked with validation attributes on them, never with a rules() array; a
 * Data, Dto or Resource that declares rules() is kept as path:line.
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class ValueRulesValidator extends ArchitectureValidator
{
    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'value-rules:1';
    }

    public function codeFiles(): array
    {
        return [base_path('tests/Architecture/Support/RulesMethodScan.php')];
    }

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

    public function message(): string
    {
        return 'Say the rule with a validation attribute; a rule no attribute says yet gets a new one.';
    }

    // ----------[ Tests ]----------

    /**
     * A Data, Dto or Resource checks its fields with validation attributes; a rule no attribute says yet gets a new one.
     */
    public function tests(): ArchitectureValidatorTestCase
    {
        return new class($this) extends ArchitectureValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            public function fixtures(): array
            {
                return [new FixtureCase('a value class with a rules method is listed and another class is not', ['tests/Deprecated/Fixtures/ValueRules/RuledValue.php', 'tests/Deprecated/Fixtures/ValueRules'], ['tests/Deprecated/Fixtures/ValueRules/RuledValue.php:16'])];
            }

            public function test_a_value_class_with_a_rules_method_is_listed_and_another_class_is_not(): void
            {
                $this->assertSame(
                    ['tests/Deprecated/Fixtures/ValueRules/RuledValue.php:16'],
                    self::locationsIn([base_path('tests/Deprecated/Fixtures/ValueRules')]),
                );
            }

            public function test_no_value_of_the_project_declares_a_rules_method(): void
            {
                $found = self::locationsIn([app_path(), ...DomainFileReader::domainCode()]);

                $this->assertNoResults($found, ArchitectureTester::messageOf(ValueRulesValidator::class));
            }

            /**
             * @param  list<string>  $folders
             * @return list<string>
             */
            private static function locationsIn(array $folders): array
            {
                $found = [];

                foreach (ArchitectureTester::findingsInFolders(ValueRulesValidator::class, $folders) as $locations) {
                    array_push($found, ...$locations);
                }

                sort($found);

                return $found;
            }
        };
    }
}
