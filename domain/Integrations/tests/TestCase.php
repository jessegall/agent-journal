<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests;

use App\Support\Files\Enums\Place;
use Domain\Integrations\IntegrationsDomain;
use Illuminate\Support\Str;
use Tests\Support\DomainBoot;
use Tests\Support\Files\UsesTemporaryPlaces;
use Tests\TestCase as BaseTestCase;

/**
 * The base of every test of the Integrations domain: the domain booted, and its sealed credentials kept in a temporary
 * folder.
 */
abstract class TestCase extends BaseTestCase
{
    use UsesTemporaryPlaces;

    protected function setUp(): void
    {
        parent::setUp();

        $this->placeInTemporaryFolder(Place::IntegrationCredentials);
        $managed = 'storage/framework/testing/managed-'.Str::lower(Str::random(8)).'.list';
        $this->app['config']->set('project-exports.managed', $managed);
    }

    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(IntegrationsDomain::class);
    }
}
