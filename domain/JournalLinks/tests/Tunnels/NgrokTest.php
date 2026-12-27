<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Tunnels;

use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\SignIns\Dto\SignIn;
use App\Engine\SignIns\Dto\SignInAnswers;
use App\Engine\SignIns\Dto\SignInDetails;
use Domain\JournalLinks\Dto\TunnelReading;
use Domain\JournalLinks\Dto\TunnelRequest;
use Domain\JournalLinks\Enums\TunnelFault;
use Domain\JournalLinks\Enums\TunnelStatus;
use Domain\JournalLinks\Tunnels\Ngrok;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(Ngrok::class)]
final class NgrokTest extends EngineTestCase
{
    /**
     * The first line is recorded from the program without a network; the others have the messages and codes that stand
     * in the program and its documentation.
     */
    #[TestWith(['ERROR:  ERR_NGROK_105', TunnelStatus::Refused])]
    #[TestWith(['{"lvl":"info","msg":"client session established"}', TunnelStatus::Open])]
    #[TestWith(['{"lvl":"eror","msg":"session closing","err":"ERR_NGROK_107"}', TunnelStatus::Refused])]
    #[TestWith(['{"lvl":"eror","msg":"heartbeat timeout, terminating session"}', TunnelStatus::Stopped])]
    #[TestWith(['{"lvl":"info","msg":"session closed, starting reconnect loop"}', TunnelStatus::Stopped])]
    #[TestWith([
        '{"t":"2026-12-24T05:59:33+0000","lvl":"eror","msg":"failed to reconnect session",'
            .'"obj":"tunnels.session","err":"failed to dial ngrok server"}',
        TunnelStatus::Stopped,
    ])]
    public function test_a_line_says_how_the_tunnel_is(string $line, TunnelStatus $state): void
    {
        $expected = $state === TunnelStatus::Stopped
            ? TunnelReading::closedFor(TunnelFault::NotReached)
            : new TunnelReading($state);

        $this->assertEquals(new Some($expected), $this->app->make(Ngrok::class)->read($line));
    }

    #[TestWith(['ERROR:  ERR_NGROK_108', TunnelFault::TooMany])]
    #[TestWith(['{"lvl":"eror","msg":"session closing","err":"ERR_NGROK_121"}', TunnelFault::TooOld])]
    #[TestWith(['{"lvl":"eror","msg":"failed to start tunnel","err":"ERR_NGROK_334"}', TunnelFault::InUse])]
    public function test_a_code_of_its_documentation_says_why_it_is_not_open(string $line, TunnelFault $fault): void
    {
        $read = $this->app->make(Ngrok::class)->read($line);

        $this->assertEquals(new Some(TunnelReading::closedFor($fault)), $read);
    }

    public function test_the_line_with_the_address_opens_the_tunnel(): void
    {
        $line = '{"lvl":"info","msg":"started tunnel","addr":"http://web:54707","url":"https://3f9a.ngrok.example"}';
        $address = new Some('https://3f9a.ngrok.example');

        $read = $this->app->make(Ngrok::class)->read($line);

        $this->assertEquals(new Some(new TunnelReading(TunnelStatus::Open, $address)), $read);
    }

    #[TestWith([''])]
    #[TestWith(['"started tunnel"'])]
    #[TestWith(['ERROR:  ERR_NGROK_1055'])]
    #[TestWith(['{"lvl":"info","msg":"open config file","path":"/c/b.yml","err":null}'])]
    #[TestWith(['{"lvl":"info","msg":"started tunnel","url":"http://3f9a.ngrok.example"}'])]
    #[TestWith(['{"lvl":"info","msg":"started tunnel","url":["https://3f9a.ngrok.example"]}'])]
    public function test_any_other_line_says_nothing(string $line): void
    {
        $this->assertEquals(new None(), $this->app->make(Ngrok::class)->read($line));
    }

    public function test_the_command_leads_only_to_the_door_and_the_key_stands_in_the_environment(): void
    {
        $ngrok = $this->app->make(Ngrok::class);

        $command = $ngrok->command(new TunnelRequest('journal-abc', 'web:54707', new SignInDetails()));
        $settings = array_find($command, str_starts_with(?, '--config='));

        $this->assertContains('web:54707', $command);
        $this->assertFileExists(substr((string) $settings, strlen('--config=')));
        $this->assertSame(['NGROK_AUTHTOKEN' => 'the-key'], $ngrok->environment(new SignIn('the-key')));
    }

    public function test_it_signs_in_with_one_key(): void
    {
        $signIn = $this->app->make(Ngrok::class)->signIn(new SignInAnswers(['authtoken' => ' 2abc_theKey ']));

        $this->assertSame('2abc_theKey', $signIn->key);
    }
}
