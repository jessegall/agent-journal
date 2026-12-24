<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Commands;

use App\Engine\Options\Some;
use Domain\JournalLinks\Commands\UpdateTunnelAccess\UpdateTunnelAccessCommand;
use Domain\JournalLinks\Data\UpdateTunnelAccessData;
use Domain\JournalLinks\Enums\TunnelProvider;
use Domain\JournalLinks\Enums\TunnelStatus;
use Domain\JournalLinks\Models\JournalTunnel;
use Domain\JournalLinks\Tests\Support\SeedsJournalTunnels;
use Domain\JournalLinks\Tunnels\TunnelKeySafe;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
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

        $this->update(TunnelProvider::Ngrok, UpdateTunnelAccessData::new(key: new Some('another-key')));

        $tunnel = JournalTunnel::of(TunnelProvider::Ngrok);

        $this->assertFalse($secrets->holds($first));
        $this->assertSame('another-key', $this->app->make(TunnelKeySafe::class)->open($tunnel));
        $this->assertSame(TunnelStatus::Starting, $tunnel->state);
    }

    #[TestWith(['tunler.example.com'])]
    #[TestWith(['https://Tunler.example.com/'])]
    public function test_a_server_is_kept_by_its_name_alone(string $typed): void
    {
        $this->actingOwner();

        $this->update(TunnelProvider::Tunler, UpdateTunnelAccessData::new(new Some($typed)));

        $this->assertSame('tunler.example.com', JournalTunnel::of(TunnelProvider::Tunler)->server->get());
    }

    #[TestWith(['http://tunler.example.com'])]
    #[TestWith(['tunler.example.com --user=x'])]
    #[TestWith(['localhost'])]
    public function test_what_is_no_name_of_a_server_is_refused(string $typed): void
    {
        $this->assertThrows(fn () => UpdateTunnelAccessData::new(new Some($typed)), ValidationException::class);
    }

    public function test_a_key_no_program_can_be_given_is_refused(): void
    {
        $key = new Some("a key\nwith lines");

        $this->assertThrows(fn () => UpdateTunnelAccessData::new(key: $key), ValidationException::class);
    }

    /**
     * Changes what the tunnel of the service is opened with.
     */
    private function update(TunnelProvider $provider, UpdateTunnelAccessData $access): void
    {
        $this->dispatch(new UpdateTunnelAccessCommand($provider, $access));
    }
}
