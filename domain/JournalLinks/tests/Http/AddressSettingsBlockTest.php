<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Http;

use App\Engine\Options\Some;
use Domain\JournalLinks\Commands\ChooseTunnel\ChooseTunnelCommand;
use Domain\JournalLinks\Commands\RecordTunnelState\RecordTunnelStateCommand;
use Domain\JournalLinks\Dto\TunnelReading;
use Domain\JournalLinks\Enums\TunnelProvider;
use Domain\JournalLinks\Enums\TunnelStatus;
use Domain\JournalLinks\Http\Settings\AddressSettingsBlock;
use Domain\JournalLinks\Tests\Support\SeedsJournalTunnels;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(AddressSettingsBlock::class)]
final class AddressSettingsBlockTest extends EngineTestCase
{
    use SeedsJournalTunnels;

    #[TestWith(['https://journal.example.com', 'public'])]
    #[TestWith(['http://localhost', 'not-public'])]
    public function test_without_a_tunnel_it_shows_the_own_address(string $address, string $state): void
    {
        config(['app.url' => $address]);

        $this->actingOwner();

        $this->settings()->assertInertia(fn (AssertableInertia $page) => $page
            ->where('sectionFooterComponent.path', 'components/settings/AddressSettings')
            ->where('settingsBlock.address', $address)
            ->where('settingsBlock.state', $state)
            ->where('settingsBlock.chosen', 'off')
            ->where('settingsBlock.choices.0.label', 'Off')
            ->where('settingsBlock.choices.1.label', 'Tunler')
            ->where('settingsBlock.choices.2.label', 'ngrok')
            ->where('settingsBlock.access', null)
            ->etc());
    }

    public function test_a_chosen_tunnel_shows_what_is_still_missing(): void
    {
        $this->actingOwner();

        $this->dispatch(new ChooseTunnelCommand(TunnelProvider::Tunler));

        $this->settings()->assertInertia(fn (AssertableInertia $page) => $page
            ->where('settingsBlock.state', 'server-needed')
            ->where('settingsBlock.access.hasServer', true)
            ->etc());

        $this->dispatch(new ChooseTunnelCommand(TunnelProvider::Ngrok));

        $this->settings()->assertInertia(fn (AssertableInertia $page) => $page
            ->where('settingsBlock.state', 'key-needed')
            ->where('settingsBlock.access.hasServer', false)
            ->where('settingsBlock.access.hasKey', false)
            ->where('settingsBlock.access.picker.path', 'exports/SecretPicker')
            ->etc());
    }

    public function test_an_open_tunnel_shows_its_address_and_never_its_key(): void
    {
        $this->actingOwner();

        $this->fakeSecrets();

        $tunnel = $this->chosenTunnel(TunnelProvider::Ngrok, 'the-key');

        $reading = new TunnelReading(TunnelStatus::Open, new Some('https://3f9a.ngrok.example'));

        $this->dispatch(new RecordTunnelStateCommand($tunnel->id, $reading));

        $this->settings()
            ->assertDontSee('the-key')
            ->assertDontSee($tunnel->key_reference->get())
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('settingsBlock.address', 'https://3f9a.ngrok.example')
                ->where('settingsBlock.state', 'open')
                ->where('settingsBlock.isTemporary', true)
                ->where('settingsBlock.access.hasKey', true)
                ->whereNot('settingsBlock.changedAt', null)
                ->etc());
    }

    public function test_only_an_owner_sees_it(): void
    {
        $this->actingOwner();
        $this->actingAs($this->newActor());

        $this->settings()->assertInertia(fn (AssertableInertia $page) => $page
            ->where('sectionFooterComponent', null)
            ->where('settingsBlock', null)
            ->etc());
    }

    /**
     * The settings of the domain.
     */
    private function settings(): TestResponse
    {
        return $this->get(route('settings.domains.show', 'journal-links'));
    }
}
