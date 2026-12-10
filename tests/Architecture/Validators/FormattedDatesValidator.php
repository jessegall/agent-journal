<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators;

use Spatie\LaravelData\Contracts\BaseData;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Support\FormattedDateArgumentScan;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Architecture\Engine\FixtureCase;

/**
 * A value class takes a date as a date, and its transformer writes the ISO text; a Data, Dto or Resource built with a
 * date formatted into text is kept as path:line.
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class FormattedDatesValidator extends ArchitectureValidator
{
    public function key(): string
    {
        return 'formatted-dates:1';
    }

    public function codeFiles(): array
    {
        return [base_path('tests/Architecture/Support/FormattedDateArgumentScan.php')];
    }

    public function collect(ParsedFile $file): array
    {
        $formatted = new FormattedDateArgumentScan()->collect($file);
        $locations = [];

        foreach ($formatted as $finding) {
            [$class, $location] = explode('|', $finding, 2);

            if (ParsedFile::isExistingClass($class) && ParsedFile::extendsType($class, BaseData::class)) {
                $locations[] = $location;
            }
        }

        return $locations;
    }

    public function message(): string
    {
        return 'Pass the date itself; the configured transformer writes its ISO text.';
    }
    /**
     * @return list<FixtureCase>
     */
    public function fixtureCases(): array
    {
        return [new FixtureCase('a date formatted before a value is built is listed', ['tests/Fixtures/FormattedDates/DatedValue.php', 'tests/Fixtures/FormattedDates'], ['tests/Fixtures/FormattedDates/DatedValue.php:24'])];
    }
}
