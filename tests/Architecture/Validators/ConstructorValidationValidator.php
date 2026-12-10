<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators;

use Spatie\LaravelData\Contracts\BaseData;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Support\ConstructorThrowScan;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Architecture\Engine\FixtureCase;

/**
 * A value class checks its fields only with validation attributes, run where it is read; a Data, Dto or Resource whose
 * constructor throws is kept as path:line.
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class ConstructorValidationValidator extends ArchitectureValidator
{
    public function key(): string
    {
        return 'constructor-validation:1';
    }

    public function codeFiles(): array
    {
        return [base_path('tests/Architecture/Support/ConstructorThrowScan.php')];
    }

    public function collect(ParsedFile $file): array
    {
        $throwing = new ConstructorThrowScan()->collect($file);
        $locations = [];

        foreach ($throwing as $finding) {
            [$class, $location] = explode('|', $finding, 2);

            if (ParsedFile::isExistingClass($class) && ParsedFile::extendsType($class, BaseData::class)) {
                $locations[] = $location;
            }
        }

        return $locations;
    }

    public function message(): string
    {
        return 'Check the field with a validation attribute on it, not in the constructor.';
    }
    /**
     * @return list<FixtureCase>
     */
    public function fixtureCases(): array
    {
        return [new FixtureCase('a value class whose constructor throws is listed and others are not', ['tests/Fixtures/ConstructorChecks/CheckedByMethod.php', 'tests/Fixtures/ConstructorChecks/CheckedInConstructor.php', 'tests/Fixtures/ConstructorChecks/CheckedThroughMethod.php', 'tests/Fixtures/ConstructorChecks'], ['tests/Fixtures/ConstructorChecks/CheckedByMethod.php:12', 'tests/Fixtures/ConstructorChecks/CheckedInConstructor.php:12', 'tests/Fixtures/ConstructorChecks/CheckedThroughMethod.php:11'])];
    }
}
