<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Tunnels;

use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\SignIns\Dto\SignIn;
use App\Engine\SignIns\Dto\SignInAnswers;
use App\Engine\SignIns\Dto\SignInDetails;
use App\Engine\SignIns\Exceptions\SignInRefused;
use Domain\JournalLinks\Dto\TunnelReading;
use Domain\JournalLinks\Dto\TunnelRequest;
use Domain\JournalLinks\Enums\TunnelFault;
use Domain\JournalLinks\Enums\TunnelStatus;
use Domain\JournalLinks\Tunnels\Tunler;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(Tunler::class)]
final class TunlerTest extends EngineTestCase
{
    /**
     * The lines are recorded from the program itself, before its own server and before one without a tunnel.
     */
    #[TestWith(['06:01:01 502 Bad Gateway; reconnecting in 2s', TunnelFault::NotReached])]
    #[TestWith(['06:01:00 control connection lost: EOF; reconnecting in 1s', TunnelFault::NotReached])]
    #[TestWith(['rejected by server: invalid or reserved domain (400 Bad Request)', TunnelFault::NameTaken])]
    #[TestWith(['rejected by server: domain is owned by another user (403 Forbidden)', TunnelFault::NameTaken])]
    #[TestWith([
        '05:59:39 cannot reach tunler.example: dial tcp: lookup tunler.example: no such host; reconnecting in 1s',
        TunnelFault::NotReached,
    ])]
    #[TestWith([
        '05:20:16 domain already has an active tunnel (domain already has an active tunnel (409 Conflict))'
            .'; reconnecting in 1s',
        TunnelFault::InUse,
    ])]
    public function test_a_line_says_why_the_tunnel_is_not_open(string $line, TunnelFault $fault): void
    {
        $read = $this->app->make(Tunler::class)->read($line);

        $this->assertEquals(new Some(TunnelReading::closedFor($fault)), $read);
    }

    #[TestWith(['rejected by server: invalid or expired secret; run `tunler login` (401 Unauthorized)'])]
    #[TestWith(['not logged in to tunler.example: run `tunler login <username> --host=tunler.example`'])]
    public function test_a_line_says_that_the_secret_is_refused(string $line): void
    {
        $read = $this->app->make(Tunler::class)->read($line);

        $this->assertEquals(new Some(new TunnelReading(TunnelStatus::Refused)), $read);
    }

    public function test_the_line_with_the_address_opens_the_tunnel(): void
    {
        $line = '06:01:00 tunnel up: https://journal-abc.tunler.example -> web:54707';
        $address = new Some('https://journal-abc.tunler.example');

        $read = $this->app->make(Tunler::class)->read($line);

        $this->assertEquals(new Some(new TunnelReading(TunnelStatus::Open, $address, isAddressKept: true)), $read);
    }

    #[TestWith([''])]
    #[TestWith(['06:01:00 tunnel up: http://journal-abc.tunler.example -> web:54707'])]
    #[TestWith(['(hint: `tunler login <username> --host=tunler.example` to refresh credentials)'])]
    public function test_any_other_line_says_nothing(string $line): void
    {
        $this->assertEquals(new None(), $this->app->make(Tunler::class)->read($line));
    }

    public function test_the_command_leads_only_to_the_door_and_the_key_stands_in_the_environment(): void
    {
        $tunler = $this->app->make(Tunler::class);
        $details = new SignInDetails(server: new Some('tunler.example'));

        $command = $tunler->command(new TunnelRequest('journal-abc', 'web:54707', $details));

        $this->assertContains('web:54707', $command);
        $this->assertContains('--domain=journal-abc', $command);

        $this->assertSame(
            [
                'TUNLER_HOST' => 'tunler.example',
                'TUNLER_SECRET' => 'the-key',
            ],
            $tunler->environment(new SignIn('the-key', $details)),
        );
    }

    #[TestWith(['tunler.example.com'])]
    #[TestWith([' https://Tunler.example.com/ '])]
    public function test_a_server_is_kept_by_its_name_alone(string $typed): void
    {
        Http::fake(['https://tunler.example.com/*' => Http::response(['version' => 'v0.2.2'])]);

        $answers = new SignInAnswers([
            'server' => $typed,
            'secret' => 'the-key',
        ]);

        $signIn = $this->app->make(Tunler::class)->signIn($answers);

        $this->assertSame('tunler.example.com', $signIn->details->server->get());
        $this->assertSame('the-key', $signIn->key);
    }

    #[TestWith(['server', ''])]
    #[TestWith(['server', 'localhost'])]
    #[TestWith(['secret', "a key\nwith lines"])]
    #[TestWith(['server', 'http://tunler.example.com'])]
    #[TestWith(['server', 'tunler.example.com --user=x'])]
    public function test_what_cannot_be_used_is_refused_at_its_field(string $field, string $typed): void
    {
        $answers = new SignInAnswers([
            'server' => 'tunler.example.com',
            'secret' => 'the-key',
            $field => $typed,
        ]);

        Http::fake();

        try {
            $this->app->make(Tunler::class)->signIn($answers);
        } catch (SignInRefused $refused) {
            $this->assertSame($field, $refused->field()->get());

            Http::assertNothingSent();

            return;
        }

        $this->fail('The sign-in was not refused.');
    }
}
