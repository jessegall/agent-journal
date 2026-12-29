<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Models;

use App\Engine\Options\Some;
use Domain\JournalLinks\Commands\RecordTunnelState\RecordTunnelStateCommand;
use Domain\JournalLinks\Dto\TunnelReading;
use Domain\JournalLinks\Enums\TunnelStatus;
use Domain\JournalLinks\Models\JournalTunnel;
use Domain\JournalLinks\Tests\Support\SeedsJournalTunnels;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(JournalTunnel::class)]
final class JournalTunnelTest extends EngineTestCase
{
    use SeedsJournalTunnels;

    public function test_an_old_sighting_does_not_give_an_open_address(): void
    {
        $this->actingOwner();
        $this->fakeSecrets();
        $tunnel = $this->chosenTunnel('tunler');
        $reading = new TunnelReading(TunnelStatus::Open, new Some('https://journal.example'));

        $this->dispatch(new RecordTunnelStateCommand($tunnel->id, $reading));

        $this->assertTrue($tunnel->fresh()->openAddress()->isDefined());

        $this->travel(91)->seconds();

        $this->assertTrue($tunnel->fresh()->openAddress()->isEmpty());
    }

    #[WritesRecords('A row of an older version, from before a tunnel kept its sign-in.')]
    public function test_a_tunnel_that_was_open_before_the_update_opens_after_it(): void
    {
        $this->actingOwner();

        $this->fakeSecrets();

        $open = $this->chosenTunnel('tunler', 'key-of-before');

        $this->migration()->down();

        DB::table('journal_tunnels')->insert([
            ...(array) DB::table('journal_tunnels')->first(),
            'id' => strtolower((string) str()->ulid()),
            'provider' => 'half-filled-in',
            'server' => null,
            'is_chosen' => false,
        ]);

        $this->migration()->up();

        $after = JournalTunnel::query()->chosen()->sole();

        $this->assertTrue($after->isSignedIn());
        $this->assertFalse($after->isAddressTemporary());
        $this->assertTrue($after->is_key_shared);
        $this->assertEquals($open->key_reference->get(), $after->key_reference->get());
        $this->assertSame('tunler.example', $after->server->get());
        $this->assertFalse(JournalTunnel::of('half-filled-in')->isSignedIn());
    }

    /**
     * The change of the table that keeps the sign-in.
     */
    private function migration(): Migration
    {
        return require dirname(__DIR__, 2)
            .'/database/migrations/2027_01_27_100000_keep_who_signed_in_to_a_tunnel.php';
    }
}
