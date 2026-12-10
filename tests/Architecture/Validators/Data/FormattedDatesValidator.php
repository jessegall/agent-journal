<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Data;

use Spatie\LaravelData\Contracts\BaseData;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\FormattedDateArgumentScan;
use Tests\Deprecated\Support\ScanCache\DomainFileReader;
use Tests\Deprecated\Support\ScanCache\ParsedFile;

/**
 * A value class takes a date as a date, and its transformer writes the ISO text; a Data, Dto or Resource built with a
 * date formatted into text is kept as path:line.
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class FormattedDatesValidator extends ArchitectureValidator
{
    // ----------[ Rule ]----------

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

    // ----------[ Tests ]----------

    /**
     * A Data, Dto or Resource is built with its dates as dates; the configured transformer writes their ISO text.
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
                return [new FixtureCase('a date formatted before a value is built is listed', ['tests/Deprecated/Fixtures/FormattedDates/DatedValue.php', 'tests/Deprecated/Fixtures/FormattedDates'], ['tests/Deprecated/Fixtures/FormattedDates/DatedValue.php:24'])];
            }

            public function test_a_date_formatted_before_a_value_is_built_is_listed(): void
            {
                $this->assertSame(
                    ['tests/Deprecated/Fixtures/FormattedDates/DatedValue.php:24'],
                    self::locationsIn([base_path('tests/Deprecated/Fixtures/FormattedDates')]),
                );
            }

            public function test_no_value_of_the_project_is_built_with_a_formatted_date(): void
            {
                $found = self::locationsIn([app_path(), ...DomainFileReader::domainCode()]);

                $this->assertNoResults($found, ArchitectureTester::messageOf(FormattedDatesValidator::class));
            }

            /**
             * @param  list<string>  $folders
             * @return list<string>
             */
            private static function locationsIn(array $folders): array
            {
                $found = [];

                foreach (ArchitectureTester::findingsInFolders(FormattedDatesValidator::class, $folders) as $locations) {
                    array_push($found, ...$locations);
                }

                sort($found);

                return $found;
            }
        };
    }
}
