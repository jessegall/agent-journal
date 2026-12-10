<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Validators\FormattedDatesValidator;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\Architecture\TestCase;

/**
 * A Data, Dto or Resource is built with its dates as dates; the configured transformer writes their ISO text.
 */
#[TimeLimit(seconds: 20, reason: 'It parses every PHP file of the project.')]
final class FormattedDatesTest extends TestCase
{
    public function test_a_date_formatted_before_a_value_is_built_is_listed(): void
    {
        $this->assertSame(
            ['tests/Fixtures/FormattedDates/DatedValue.php:24'],
            self::locationsIn([base_path('tests/Fixtures/FormattedDates')]),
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
}
