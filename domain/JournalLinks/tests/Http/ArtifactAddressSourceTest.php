<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Http;

use App\Engine\Sharing\Enums\LinkDoor;
use App\Engine\SignIns\Dto\SignIn;
use Domain\JournalLinks\Commands\SignInToTunnel\SignInToTunnelCommand;
use Domain\JournalLinks\Commands\SwitchTunnelService\SwitchTunnelServiceCommand;
use Domain\JournalLinks\Http\Support\ArtifactAddressSource;
use Domain\JournalLinks\Tests\Support\SeedsJournalTunnels;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * What a share dialog is told about the public address.
 */
#[TestSubject(ArtifactAddressSource::class)]
final class ArtifactAddressSourceTest extends EngineTestCase
{
    use SeedsJournalTunnels;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        config(['app.url' => 'http://localhost']);

        $this->actingOwner();

        $this->fakeSecrets();
    }

    public function test_it_offers_each_signed_in_service_by_name_and_one_off_leads_to_nothing_to_press(): void
    {
        $this->assertSame([], $this->source()->read()->tunnels);

        $this->dispatch(new SignInToTunnelCommand('tunler', new SignIn('key-of-tunler')));
        $this->dispatch(new SignInToTunnelCommand('ngrok', new SignIn('key-of-ngrok')));

        [$tunler, $ngrok] = $this->source()->read()->tunnels;

        $this->assertTrue($tunler->action->isEmpty());
        $this->assertSame('Starting…', $tunler->state);
        $this->assertSame('Use', $ngrok->action->get()->label);
        $this->assertSame(__('journal-links.service.states.signed-in'), $ngrok->state);
        $this->assertSame('Another device can use this address', $ngrok->caution->get());

        $this->dispatch(new SwitchTunnelServiceCommand('ngrok', false));

        [, $off] = $this->source()->read()->tunnels;

        $this->assertSame('Off', $off->state);
        $this->assertTrue($off->action->isEmpty());
    }

    public function test_an_own_public_address_needs_nothing_and_others_are_told_to_ask_an_owner(): void
    {
        config(['app.url' => 'https://journal.example.com']);

        $this->assertSame('https://journal.example.com', $this->source()->read()->address->get());

        config(['app.url' => 'http://localhost']);

        $this->app->forgetScopedInstances();

        $shown = $this->asActor($this->newActor(), fn () => $this->source()->read());

        $this->assertSame('Ask a journal owner to set up a public address', $shown->restriction->get());
        $this->assertSame([], $shown->tunnels);
    }

    public function test_an_address_stands_for_a_public_name_alone_while_no_tunnel_serves(): void
    {
        $this->assertTrue($this->source()->standing()->isEmpty());

        config(['app.url' => 'https://journal.example.com']);

        $this->app->forgetScopedInstances();

        $address = $this->source()->standing()->get();

        $this->assertSame('https://journal.example.com', $address->origin);
        $this->assertSame(LinkDoor::Direct, $address->door);
    }

    /**
     * The source the share dialog asks.
     */
    private function source(): ArtifactAddressSource
    {
        return $this->app->make(ArtifactAddressSource::class);
    }
}
