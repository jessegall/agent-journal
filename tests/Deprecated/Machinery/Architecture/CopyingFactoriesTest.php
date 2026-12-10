<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Architecture;

use Tests\Architecture\Support\CopyingFactoryRule;
use Tests\Architecture\TestCase;
use Tests\Deprecated\Support\ScanCache\DomainFileReader;
use Tests\Deprecated\Support\TimeLimits\TimeLimit;

/**
 * A Data, Dto or Resource is hydrated from its source by Spatie, its renamed fields mapped with #[MapInputName]; a
 * factory that only copies the source's fields one by one is listed.
 */
#[TimeLimit(seconds: 20, reason: 'It parses every PHP file of the project.')]
final class CopyingFactoriesTest extends TestCase
{
    public function test_a_factory_that_only_copies_fields_is_listed_and_one_that_derives_a_field_passes(): void
    {
        $this->assertSame(
            ['tests/Deprecated/Fixtures/CopyingFactories/CopiedCard.php:16'],
            CopyingFactoryRule::in([base_path('tests/Deprecated/Fixtures/CopyingFactories')]),
        );
    }

    public function test_no_value_of_the_project_copies_its_source_field_by_field(): void
    {
        $this->assertNoResults(CopyingFactoryRule::in([app_path(), ...DomainFileReader::domainCode()]));
    }
}
