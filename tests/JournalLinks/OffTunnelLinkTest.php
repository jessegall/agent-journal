<?php

declare(strict_types=1);

namespace Tests\JournalLinks;

use Domain\JournalLinks\Commands\SwitchTunnelService\SwitchTunnelServiceCommand;
use Domain\JournalLinks\Http\Resolvers\TunnelsDataResolver;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * A service that is off leads from Tunnels to its page among the integrations.
 */
#[TestSubject(TunnelsDataResolver::class)]
final class OffTunnelLinkTest extends EngineTestCase
{
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        config(['app.url' => 'http://localhost']);

        $this->actingOwner();
        $this->fakeSecrets();
    }

    public function test_a_service_that_is_off_leads_to_the_integrations(): void
    {
        $this->dispatch(new SwitchTunnelServiceCommand('tunler', false));

        $links = $this->app->make(TunnelsDataResolver::class)->resolve()->disabled;

        $label = __('journal-links.tunnels.off_service', ['service' => 'Tunler']);

        $this->assertSame([$label], array_column($links, 'label'));
        $this->assertSame(route('integrations.services.show', 'tunler'), $links[0]->href->get());
    }
}
