<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Tunnels;

use App\Engine\Options\None;
use App\Engine\Options\Some;
use Domain\JournalLinks\Dto\TunnelReading;
use Domain\JournalLinks\Enums\TunnelProvider;
use Domain\JournalLinks\Enums\TunnelStatus;
use Domain\JournalLinks\Tests\Support\SeedsJournalTunnels;
use Domain\JournalLinks\Tunnels\TunlerClient;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(TunlerClient::class)]
final class TunlerClientTest extends EngineTestCase
{
    use SeedsJournalTunnels;

    /**
     * The lines are recorded from the program itself, before a server without a tunnel.
     */
    #[TestWith(['06:01:00 control connection lost: EOF; reconnecting in 1s', TunnelStatus::Stopped])]
    #[TestWith(['06:01:01 502 Bad Gateway; reconnecting in 2s', TunnelStatus::Stopped])]
    #[TestWith([
        '05:59:39 cannot reach tunler.example: dial tcp: lookup tunler.example: no such host; reconnecting in 1s',
        TunnelStatus::Stopped,
    ])]
    #[TestWith(['rejected by server: invalid or missing key (401 Unauthorized)', TunnelStatus::Refused])]
    #[TestWith([
        'not logged in to tunler.example: run `tunler login <username> --host=tunler.example`',
        TunnelStatus::Refused,
    ])]
    public function test_a_line_says_that_the_tunnel_is_not_open(string $line, TunnelStatus $state): void
    {
        $this->assertEquals(new Some(new TunnelReading($state)), $this->app->make(TunlerClient::class)->read($line));
    }

    public function test_the_line_with_the_address_opens_the_tunnel(): void
    {
        $line = '06:01:00 tunnel up: https://journal-abc.tunler.example -> web:54707';
        $address = new Some('https://journal-abc.tunler.example');

        $read = $this->app->make(TunlerClient::class)->read($line);

        $this->assertEquals(new Some(new TunnelReading(TunnelStatus::Open, $address)), $read);
    }

    #[TestWith(['(hint: `tunler login <username> --host=tunler.example` to refresh credentials)'])]
    #[TestWith(['06:01:00 tunnel up: http://journal-abc.tunler.example -> web:54707'])]
    #[TestWith([''])]
    public function test_any_other_line_says_nothing(string $line): void
    {
        $this->assertEquals(new None(), $this->app->make(TunlerClient::class)->read($line));
    }

    public function test_the_command_leads_only_to_the_door_and_never_holds_the_key(): void
    {
        $this->actingOwner();

        $this->fakeSecrets();

        $tunnel = $this->chosenTunnel(TunnelProvider::Tunler);
        $client = $this->app->make(TunlerClient::class);

        $command = $client->command($tunnel);

        $this->assertContains('web:54707', $command);
        $this->assertContains("--domain={$tunnel->name}", $command);
        $this->assertStringNotContainsString('the-key', implode(' ', $command));

        $this->assertSame(
            [
                'TUNLER_HOST' => 'tunler.example',
                'TUNLER_SECRET' => 'the-key',
            ],
            $client->environment($tunnel, 'the-key'),
        );
    }
}
