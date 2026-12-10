<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Architecture;

use Tests\Architecture\Support\ModelFieldRule;
use Tests\Architecture\TestCase;
use Tests\Deprecated\Support\ScanCache\DomainFileReader;
use Tests\Deprecated\Support\TimeLimits\TimeLimit;

/**
 * A model's fields go out only through its one Resource: a value built from the model's fields, or from the model
 * whole, that is no Resource of it is listed.
 */
#[TimeLimit(seconds: 20, reason: 'It parses every PHP file of the project.')]
final class ModelFieldsTest extends TestCase
{
    private const string FIXTURE = 'tests/Deprecated/Fixtures/ModelFields';

    public function test_a_value_built_from_a_model_past_its_resource_is_listed_and_one_through_it_passes(): void
    {
        $this->assertSame(
            [
                self::FIXTURE.'/Data/BookCard.php:22',
                self::FIXTURE.'/Data/BookCard.php:27',
                self::FIXTURE.'/Data/BookCard.php:41',
                self::FIXTURE.'/Data/BookCard.php:46',
            ],
            ModelFieldRule::bypassingIn([base_path(self::FIXTURE)]),
        );
    }

    public function test_no_value_of_the_project_is_built_from_a_model_past_its_resource(): void
    {
        $this->assertNoResults(ModelFieldRule::bypassingIn([app_path(), ...DomainFileReader::domainCode()]));
    }
}
