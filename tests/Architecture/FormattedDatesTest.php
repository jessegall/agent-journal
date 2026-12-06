<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Support\FormattedDateScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;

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
            FormattedDateScan::in([base_path('tests/Fixtures/FormattedDates')]),
        );
    }

    public function test_no_value_of_the_project_is_built_with_a_formatted_date(): void
    {
        $this->assertNoResults(FormattedDateScan::in([app_path(), ...DomainFileReader::domainCode()]));
    }
}
