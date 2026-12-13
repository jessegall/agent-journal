<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Data;

use Override;
use Spatie\LaravelData\Contracts\BaseData;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Validators\Pages\FormattedDateArgumentScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\ParsedFile;

/**
 * A value class takes a date as a date, and its transformer writes the ISO text; a Data, Dto or Resource built with a
 * date formatted into text is kept as path:line.
 *
 * @extends CodeValidator<string>
 */
final readonly class FormattedDatesValidator extends CodeValidator
{

    // ----------[ Rule ]----------

    #[Override]
    public function key(): string
    {
        return 'formatted-dates:1';
    }

    #[Override]
    public function codeFiles(): array
    {
        return [
            base_path('tests/Architecture/Validators/Pages/FormattedDateArgumentScan.php'),
        ];
    }

    #[Override]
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

    #[Override]
    public function message(): string
    {
        return 'Pass the date itself; the configured transformer writes its ISO text.';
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
                    new FixtureCase('a date formatted before a value is built is listed', [
                        'tests/Fixtures/FormattedDates/DatedValue.php',
                        'tests/Fixtures/FormattedDates',
                    ], ['tests/Fixtures/FormattedDates/DatedValue.php:24']),
                ];
            }

            public function test_a_date_formatted_before_a_value_is_built_is_listed(): void
            {
                $this->assertSame(
                    [
                        'tests/Fixtures/FormattedDates/DatedValue.php:24',
                    ],
                    self::locationsIn([base_path('tests/Fixtures/FormattedDates')]),
                );
            }

            public function test_no_value_of_the_project_is_built_with_a_formatted_date(): void
            {
                $found = self::locationsIn([app_path(), ...DomainFileReader::domainCode()]);

                $this->assertNoResults($found, CodeValidatorRegistry::messageOf(FormattedDatesValidator::class));
            }

            /**
             * @param  list<string>  $folders
             * @return list<string>
             */
            private static function locationsIn(array $folders): array
            {
                $found = [];

                foreach (CodeValidatorRegistry::findingsInFolders(FormattedDatesValidator::class, $folders) as $locations) {
                    array_push($found, ...$locations);
                }

                sort($found);

                return $found;
            }
        };
    }
}
