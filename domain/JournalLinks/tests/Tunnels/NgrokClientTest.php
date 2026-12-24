<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Tunnels;

use App\Engine\Options\None;
use App\Engine\Options\Some;
use Domain\JournalLinks\Dto\TunnelReading;
use Domain\JournalLinks\Enums\TunnelProvider;
use Domain\JournalLinks\Enums\TunnelStatus;
use Domain\JournalLinks\Tests\Support\SeedsJournalTunnels;
use Domain\JournalLinks\Tunnels\NgrokClient;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(NgrokClient::class)]
final class NgrokClientTest extends EngineTestCase
{
    use SeedsJournalTunnels;

    /**
     * The first line is recorded from the program without a network; the others have the messages and codes that stand
     * in the program and its documentation.
     */
    #[TestWith([
        '{"t":"2026-12-24T05:59:33+0000","lvl":"eror","msg":"failed to reconnect session","obj":"tunnels.session","err":"failed to dial ngrok server"}',
        TunnelStatus::Stopped,
    ])]
    #[TestWith(['{"lvl":"info","msg":"session closed, starting reconnect loop"}', TunnelStatus::Stopped])]
    #[TestWith(['{"lvl":"eror","msg":"heartbeat timeout, terminating session"}', TunnelStatus::Stopped])]
    #[TestWith(['{"lvl":"info","msg":"client session established"}', TunnelStatus::Open])]
    #[TestWith(['ERROR:  ERR_NGROK_105', TunnelStatus::Refused])]
    #[TestWith(['{"lvl":"eror","msg":"session closing","err":"ERR_NGROK_107"}', TunnelStatus::Refused])]
    public function test_a_line_says_how_the_tunnel_is(string $line, TunnelStatus $state): void
    {
        $this->assertEquals(new Some(new TunnelReading($state)), $this->app->make(NgrokClient::class)->read($line));
    }

    public function test_the_line_with_the_address_opens_the_tunnel(): void
    {
        $line = '{"lvl":"info","msg":"started tunnel","addr":"http://web:54707","url":"https://3f9a.ngrok.example"}';
        $address = new Some('https://3f9a.ngrok.example');

        $read = $this->app->make(NgrokClient::class)->read($line);

        $this->assertEquals(new Some(new TunnelReading(TunnelStatus::Open, $address)), $read);
    }

    #[TestWith(['{"lvl":"info","msg":"open config file","path":"/c/b.yml","err":null}'])]
    #[TestWith(['{"lvl":"info","msg":"started tunnel","url":"http://3f9a.ngrok.example"}'])]
    #[TestWith(['{"lvl":"info","msg":"started tunnel","url":["https://3f9a.ngrok.example"]}'])]
    #[TestWith(['ERROR:  ERR_NGROK_1055'])]
    #[TestWith(['"started tunnel"'])]
    #[TestWith([''])]
    public function test_any_other_line_says_nothing(string $line): void
    {
        $this->assertEquals(new None(), $this->app->make(NgrokClient::class)->read($line));
    }

    public function test_the_command_leads_only_to_the_door_and_never_holds_the_key(): void
    {
        $this->actingOwner();

        $this->fakeSecrets();

        $tunnel = $this->chosenTunnel(TunnelProvider::Ngrok);
        $client = $this->app->make(NgrokClient::class);

        $command = $client->command($tunnel);
        $settings = array_find($command, str_starts_with(?, '--config='));

        $this->assertContains('web:54707', $command);
        $this->assertFileExists(substr((string) $settings, strlen('--config=')));
        $this->assertStringNotContainsString('the-key', implode(' ', $command));
        $this->assertSame(['NGROK_AUTHTOKEN' => 'the-key'], $client->environment($tunnel, 'the-key'));
    }
}
