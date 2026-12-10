<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators;

use Spatie\LaravelData\Contracts\BaseData;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Support\RulesMethodScan;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Architecture\Engine\FixtureCase;

/**
 * A value class says how its fields are checked with validation attributes on them, never with a rules() array; a
 * Data, Dto or Resource that declares rules() is kept as path:line.
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class ValueRulesValidator extends ArchitectureValidator
{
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
    /**
     * @return list<FixtureCase>
     */
    public function fixtureCases(): array
    {
        return [new FixtureCase('a value class with a rules method is listed and another class is not', ['tests/Fixtures/ValueRules/RuledValue.php', 'tests/Fixtures/ValueRules'], ['tests/Fixtures/ValueRules/RuledValue.php:16'])];
    }
}
