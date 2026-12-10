<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests;

use App\Deprecated\Support\Files\Enums\RootFolder;
use Domain\Integrations\IntegrationsDomain;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Files\UsesTemporaryRootFolders;
use Tests\Deprecated\TestCase as BaseTestCase;

/**
 * The base of every test of the Integrations domain: the domain booted, and its sealed credentials kept in a temporary
 * folder.
 */
abstract class TestCase extends BaseTestCase
{
    use UsesTemporaryRootFolders;

    protected function setUp(): void
    {
        parent::setUp();

        $this->useTemporaryFolderFor(RootFolder::IntegrationCredentials);
    }

    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(IntegrationsDomain::class);
    }
}
