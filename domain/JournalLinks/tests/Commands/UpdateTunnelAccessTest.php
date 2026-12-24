<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Commands;

use App\Engine\Bus\Exceptions\CommandDataInvalid;
use Domain\JournalLinks\Commands\UpdateTunnelAccess\UpdateTunnelAccessCommand;
use Domain\JournalLinks\Data\UpdateTunnelAccessData;
use Domain\JournalLinks\Enums\TunnelProvider;
use Domain\JournalLinks\Enums\TunnelState;
use Domain\JournalLinks\Models\JournalTunnel;
use Domain\JournalLinks\Tests\Support\SeedsJournalTunnels;
use Domain\JournalLinks\Tunnels\TunnelKeySafe;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(UpdateTunnelAccessCommand::class)]
final class UpdateTunnelAccessTest extends EngineTestCase
{
    use SeedsJournalTunnels;

    public function test_the_key_is_sealed_and_stands_nowhere_in_the_database(): void
    {
        $this->actingOwner();
        $this->fakeSecrets();

        $tunnel = $this->chosenTunnel(TunnelProvider::Ngrok, '2abc_theKey');

        $columns = json_encode(DB::table('journal_tunnels')->get(), JSON_THROW_ON_ERROR);

        $this->assertStringNotContainsString('2abc_theKey', $columns);
        $this->assertStringNotContainsString('2abc_theKey', $tunnel->asResource()->toJson());
        $this->assertSame('2abc_theKey', $this->app->make(TunnelKeySafe::class)->open($tunnel));
    }

    public function test_a_new_key_replaces_the_one_before_and_starts_the_tunnel_anew(): void
    {
        $this->actingOwner();

        $secrets = $this->fakeSecrets();
        $first = $this->chosenTunnel(TunnelProvider::Ngrok)->key_reference->get();

        $this->update(TunnelProvider::Ngrok, ['key' => 'another-key']);

        $tunnel = JournalTunnel::of(TunnelProvider::Ngrok);

        $this->assertFalse($secrets->holds($first));
        $this->assertSame('another-key', $this->app->make(TunnelKeySafe::class)->open($tunnel));
        $this->assertSame(TunnelState::Starting, $tunnel->state);
    }

    #[TestWith(['tunler.example.com'])]
    #[TestWith(['https://Tunler.example.com/'])]
    public function test_a_server_is_kept_by_its_name_alone(string $typed): void
    {
        $this->actingOwner();

        $this->update(TunnelProvider::Tunler, ['server' => $typed]);

        $this->assertSame('tunler.example.com', JournalTunnel::of(TunnelProvider::Tunler)->server->get());
    }

    #[TestWith([['server' => 'http://tunler.example.com']])]
    #[TestWith([['server' => 'tunler.example.com --user=x']])]
    #[TestWith([['server' => 'localhost']])]
    #[TestWith([['key' => "a key\nwith lines"]])]
    public function test_what_no_program_can_be_given_is_refused(array $access): void
    {
        $this->actingOwner();
        $this->fakeSecrets();

        $this->assertThrows(fn () => $this->update(TunnelProvider::Tunler, $access), CommandDataInvalid::class);
    }

    /**
     * Changes what the tunnel of the service is opened with.
     *
     * @param  TunnelProvider  $provider
     * @param  array<string, string>  $access
     */
    private function update(TunnelProvider $provider, array $access): void
    {
        $this->dispatch(new UpdateTunnelAccessCommand($provider, UpdateTunnelAccessData::from($access)));
    }
}
