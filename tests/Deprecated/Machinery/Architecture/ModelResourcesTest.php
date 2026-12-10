<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Architecture;

use Tests\Architecture\Support\ModelResourceRule;
use Tests\Architecture\TestCase;
use Tests\Deprecated\Support\ScanCache\DomainFileReader;
use Tests\Deprecated\Support\TimeLimits\TimeLimit;

/**
 * Every model of the journal gives its own one Resource through asResource(), so its fields go out only through it.
 */
#[TimeLimit(seconds: 20, reason: 'It parses every PHP file of the project.')]
final class ModelResourcesTest extends TestCase
{
    private const string FIXTURE = 'tests/Deprecated/Fixtures/ModelResources';

    public function test_a_model_without_its_resource_is_listed(): void
    {
        $this->assertSame(
            [self::FIXTURE.'/Models/Bulb.php:12'],
            ModelResourceRule::withoutResourceIn([base_path(self::FIXTURE)]),
        );
    }

    public function test_two_models_giving_one_resource_are_listed_and_a_model_with_its_passes(): void
    {
        $this->assertSame(
            [self::FIXTURE.'/Models/Chair.php:13', self::FIXTURE.'/Models/Table.php:13'],
            ModelResourceRule::sharingResourceIn([base_path(self::FIXTURE)]),
        );
    }

    public function test_a_resource_built_outside_its_model_is_listed(): void
    {
        $this->assertSame(
            [self::FIXTURE.'/Support/LampShowcase.php:17', self::FIXTURE.'/Support/LampShowcase.php:22'],
            ModelResourceRule::builtOutsideModelIn([base_path(self::FIXTURE)]),
        );
    }

    public function test_every_model_of_the_project_gives_its_resource(): void
    {
        $folders = [app_path(), ...DomainFileReader::domainCode()];

        $this->assertNoResults(ModelResourceRule::withoutResourceIn($folders));
        $this->assertNoResults(ModelResourceRule::sharingResourceIn($folders));
        $this->assertNoResults(ModelResourceRule::builtOutsideModelIn($folders), 'Make the resource through its model: $model->asResource().');
    }
}
