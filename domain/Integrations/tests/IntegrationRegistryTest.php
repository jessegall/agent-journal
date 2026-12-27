<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests;

use Domain\Integrations\Data\IntegrationManifestData;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use Domain\Integrations\IntegrationRegistry;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(IntegrationRegistry::class)]
final class IntegrationRegistryTest extends EngineTestCase
{
    /**
     * What every connected account of GitHub was approved for: with another value each would have to be approved again.
     */
    private const string CONNECTION = 'c750b91d378d19743f4cf849d81754abb3a2e1090ec10d68dd95975df3932046';

    private const string READS = '6cb5c20b6ea683ba3807c4615c69008ca4a07725ca06ece2d59c2a3291ceada8';

    public function test_github_is_what_connected_accounts_were_approved_for(): void
    {
        $github = $this->app->make(IntegrationRegistry::class)->github();

        $this->assertSame(IntegrationManifestData::GITHUB, $github->key);
        $this->assertSame(self::CONNECTION, $github->connectionHash());
        $this->assertSame(self::READS, $github->readsHash());
    }

    public function test_only_github_comes_with_the_journal(): void
    {
        $services = $this->app->make(IntegrationRegistry::class);

        $this->assertTrue($services->find('linear')->isEmpty());
        $this->assertThrows(static fn () => $services->get('linear'), IntegrationAccountRefused::class);
    }
}
