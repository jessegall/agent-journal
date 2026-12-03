<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Support\DomainFiles;
use Tests\Architecture\Support\ModelResources;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * Every model of the journal gives its own one Resource through asResource(), so its fields go out only through it.
 */
#[TimeLimit(seconds: 20, reason: 'It parses every PHP file of the project.')]
final class ModelResourcesTest extends TestCase
{
    private const string FIXTURE = 'tests/Fixtures/ModelResources';

    public function test_a_model_without_its_resource_is_listed(): void
    {
        $this->assertSame(
            [self::FIXTURE.'/Models/Bulb.php:12'],
            ModelResources::withoutResourceIn([base_path(self::FIXTURE)]),
        );
    }

    public function test_two_models_giving_one_resource_are_listed_and_a_model_with_its_own_passes(): void
    {
        $this->assertSame(
            [self::FIXTURE.'/Models/Chair.php:13', self::FIXTURE.'/Models/Table.php:13'],
            ModelResources::sharingResourceIn([base_path(self::FIXTURE)]),
        );
    }

    public function test_every_model_of_the_project_gives_its_own_resource(): void
    {
        $folders = [app_path(), ...DomainFiles::domainCode()];

        $this->assertNoResults(ModelResources::withoutResourceIn($folders));
        $this->assertNoResults(ModelResources::sharingResourceIn($folders));
    }
}
