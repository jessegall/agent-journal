<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Commands;

use App\Engine\Options\Some;
use App\Engine\SignIns\Dto\SignIn;
use App\Engine\SignIns\Dto\SignInDetails;
use Domain\JournalLinks\Commands\SignInToTunnel\SignInToTunnelCommand;
use Domain\JournalLinks\Enums\TunnelStatus;
use Domain\JournalLinks\Models\JournalTunnel;
use Domain\JournalLinks\Tests\Support\SeedsJournalTunnels;
use Domain\JournalLinks\Tunnels\TunnelKeySafe;
use Illuminate\Support\Facades\DB;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(SignInToTunnelCommand::class)]
final class SignInToTunnelTest extends EngineTestCase
{
    use SeedsJournalTunnels;

    public function test_the_key_is_sealed_and_stands_nowhere_in_the_database(): void
    {
        $this->actingOwner();

        $this->fakeSecrets();

        $tunnel = $this->chosenTunnel('ngrok', '2abc_theKey');

        $columns = json_encode(DB::table('journal_tunnels')->get(), JSON_THROW_ON_ERROR);

        $this->assertStringNotContainsString('2abc_theKey', $columns);
        $this->assertStringNotContainsString('2abc_theKey', $tunnel->asResource()->toJson());
        $this->assertSame('2abc_theKey', $this->app->make(TunnelKeySafe::class)->open($tunnel));
    }

    public function test_the_tunnel_keeps_whose_sign_in_it_is_and_who_did_it(): void
    {
        $owner = $this->actingOwner();

        $this->fakeSecrets();

        $details = new SignInDetails(new Some('smith'), new Some('tunnel.example'), new Some('https://smith.example'));

        $this->dispatch(new SignInToTunnelCommand('tunler', new SignIn('the-key', $details, isKeyShared: false)));

        $tunnel = JournalTunnel::of('tunler');

        $this->assertTrue($tunnel->isSignedIn());
        $this->assertSame('smith', $tunnel->username->get());
        $this->assertSame('tunnel.example', $tunnel->server->get());
        $this->assertSame('https://smith.example', $tunnel->own_address->get());
        $this->assertSame($owner->actorId(), $tunnel->signer_actor_id->get());
        $this->assertFalse($tunnel->is_key_shared);
    }

    public function test_a_new_sign_in_replaces_the_one_before_and_starts_the_tunnel_anew(): void
    {
        $this->actingOwner();

        $secrets = $this->fakeSecrets();
        $first = $this->chosenTunnel('tunler')->key_reference->get();

        $this->dispatch(new SignInToTunnelCommand('tunler', new SignIn('another-key')));

        $tunnel = JournalTunnel::of('tunler');

        $this->assertFalse($secrets->holds($first));
        $this->assertSame('another-key', $this->app->make(TunnelKeySafe::class)->open($tunnel));
        $this->assertTrue($tunnel->server->isEmpty());
        $this->assertSame(TunnelStatus::Starting, $tunnel->state);
    }
}
