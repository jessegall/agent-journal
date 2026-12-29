<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Tunnels;

use App\Engine\Options\Some;
use Domain\JournalLinks\Dto\TunnelReading;
use Domain\JournalLinks\Enums\TunnelFault;
use Domain\JournalLinks\Enums\TunnelStatus;
use Domain\JournalLinks\Tunnels\Ngrok;
use Domain\JournalLinks\Tunnels\Tunler;
use Domain\JournalLinks\Tunnels\TunnelLineReader;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(TunnelLineReader::class)]
final class TunnelLineReaderTest extends EngineTestCase
{
    private const string UP = '06:01:00 tunnel up: https://journal-abc.tunler.example -> web:54707';

    public function test_a_line_that_comes_in_pieces_is_read_once_it_is_whole(): void
    {
        $lines = $this->reader(Tunler::class);

        $lines->record('out', substr(self::UP, 0, 30));
        $lines->record('err', "a line of the other stream\n");

        $this->assertSame(TunnelStatus::Starting, $lines->newest->state);

        $lines->record('out', substr(self::UP, 30)."\n");

        $address = new Some('https://journal-abc.tunler.example');

        $this->assertEquals(new TunnelReading(TunnelStatus::Open, $address, isAddressKept: true), $lines->newest);
    }

    public function test_the_last_line_is_read_without_its_end_once_the_program_ended(): void
    {
        $lines = $this->reader(Tunler::class);

        $lines->record('err', 'rejected by server: invalid or missing key (401 Unauthorized)');

        $lines->finish();

        $this->assertSame(TunnelStatus::Refused, $lines->newest->state);
    }

    public function test_a_tunnel_that_lost_its_server_keeps_its_address(): void
    {
        $lines = $this->reader(Tunler::class);

        $lines->record('out', self::UP."\n06:01:00 control connection lost: EOF; reconnecting in 1s\n");

        $address = new Some('https://journal-abc.tunler.example');

        $expected = new TunnelReading(TunnelStatus::Stopped, $address, true, new Some(TunnelFault::NotReached), true);

        $this->assertEquals($expected, $lines->newest);
    }

    public function test_a_session_without_an_address_is_not_open_yet(): void
    {
        $lines = $this->reader(Ngrok::class);

        $lines->record('out', '{"lvl":"info","msg":"client session established"}'."\n");

        $this->assertSame(TunnelStatus::Starting, $lines->newest->state);
    }

    public function test_a_reconnected_session_waits_for_a_new_address(): void
    {
        $lines = $this->reader(Ngrok::class);

        $lines->record('out', '{"lvl":"info","msg":"started tunnel","url":"https://journal.example"}'."\n");
        $lines->record('out', '{"lvl":"info","msg":"session closed, starting reconnect loop"}'."\n");
        $lines->record('out', '{"lvl":"info","msg":"client session established"}'."\n");

        $this->assertSame(TunnelStatus::Stopped, $lines->newest->state);
    }

    public function test_a_taken_name_ends_the_current_run(): void
    {
        $lines = $this->reader(Tunler::class);

        $lines->record('out', self::UP."\n");
        $lines->record('err', "rejected by server: domain is owned by another user (403 Forbidden)\n");
        $lines->record('out', self::UP."\n");

        $this->assertSame(TunnelStatus::Stopped, $lines->newest->state);
        $this->assertEquals(new Some(TunnelFault::NameTaken), $lines->newest->fault);
    }

    public function test_an_address_in_use_ends_the_current_run(): void
    {
        $lines = $this->reader(Tunler::class);

        $lines->record('out', self::UP."\n");
        $lines->record('err', "domain already has an active tunnel (409 Conflict); reconnecting in 1s\n");
        $lines->record('out', self::UP."\n");

        $this->assertSame(TunnelStatus::Stopped, $lines->newest->state);
        $this->assertEquals(new Some(TunnelFault::InUse), $lines->newest->fault);
    }

    public function test_a_tunnel_waits_for_an_address_printed_by_its_program(): void
    {
        $lines = new TunnelLineReader($this->app->make(Ngrok::class), new Some('https://journal.example'));

        $lines->record('out', '{"lvl":"info","msg":"client session established"}'."\n");

        $this->assertSame(TunnelStatus::Starting, $lines->newest->state);
    }

    /**
     * A reader of what the program of the service prints.
     *
     * @param  class-string<Tunler|Ngrok>  $service
     * @return TunnelLineReader
     */
    private function reader(string $service): TunnelLineReader
    {
        return new TunnelLineReader($this->app->make($service));
    }
}
