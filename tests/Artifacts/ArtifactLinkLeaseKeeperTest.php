<?php

declare(strict_types=1);

namespace Tests\Artifacts;

use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use Domain\Artifacts\Models\ArtifactLink;
use Domain\Artifacts\Models\ArtifactLinkLease;
use Domain\Artifacts\Support\ArtifactLinkLeaseKeeper;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * The lease that links open under, at the journal's own public address.
 */
#[TestSubject(ArtifactLinkLeaseKeeper::class)]
final class ArtifactLinkLeaseKeeperTest extends EngineTestCase
{
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        config(['app.url' => 'https://journal.example.com']);
    }

    public function test_it_leases_the_address_only_while_links_are_on(): void
    {
        $this->app->make(ArtifactLinkLeaseKeeper::class)->run();

        $this->assertTrue(ArtifactLinkLease::runningAddress()->isEmpty());

        $this->dispatch(new UpdateSettingCommand(ArtifactLink::ON_SETTING, true));
        $this->app->make(ArtifactLinkLeaseKeeper::class)->run();

        $this->assertSame('https://journal.example.com', ArtifactLinkLease::runningAddress()->get()->origin);
    }
}
