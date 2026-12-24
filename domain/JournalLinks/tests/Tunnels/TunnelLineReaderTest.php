<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Tunnels;

use App\Engine\Options\Some;
use Domain\JournalLinks\Dto\TunnelReading;
use Domain\JournalLinks\Enums\TunnelState;
use Domain\JournalLinks\Tunnels\NgrokProgram;
use Domain\JournalLinks\Tunnels\TunlerProgram;
use Domain\JournalLinks\Tunnels\TunnelLineReader;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(TunnelLineReader::class)]
final class TunnelLineReaderTest extends EngineTestCase
{
    private const string UP = '06:01:00 tunnel up: https://journal-abc.tunler.example -> web:54707';

    public function test_a_line_that_comes_in_pieces_is_read_once_it_is_whole(): void
    {
        $lines = $this->reader(TunlerProgram::class);

        $lines->take('out', substr(self::UP, 0, 30));
        $lines->take('err', "a line of the other stream\n");

        $this->assertSame(TunnelState::Starting, $lines->newest->state);

        $lines->take('out', substr(self::UP, 30)."\n");

        $address = new Some('https://journal-abc.tunler.example');

        $this->assertEquals(new TunnelReading(TunnelState::Open, $address), $lines->newest);
    }

    public function test_the_last_line_is_read_without_its_end_once_the_program_ended(): void
    {
        $lines = $this->reader(TunlerProgram::class);

        $lines->take('err', 'rejected by server: invalid or missing key (401 Unauthorized)');
        $lines->finish();

        $this->assertSame(TunnelState::Refused, $lines->newest->state);
    }

    public function test_a_tunnel_that_lost_its_server_keeps_its_address(): void
    {
        $lines = $this->reader(TunlerProgram::class);

        $lines->take('out', self::UP."\n06:01:00 control connection lost: EOF; reconnecting in 1s\n");

        $address = new Some('https://journal-abc.tunler.example');

        $this->assertEquals(new TunnelReading(TunnelState::Stopped, $address), $lines->newest);
    }

    public function test_a_session_without_an_address_is_not_open_yet(): void
    {
        $lines = $this->reader(NgrokProgram::class);

        $lines->take('out', '{"lvl":"info","msg":"client session established"}'."\n");

        $this->assertSame(TunnelState::Starting, $lines->newest->state);
    }

    /**
     * A reader of what the program prints.
     *
     * @param  class-string<TunlerProgram|NgrokProgram>  $program
     */
    private function reader(string $program): TunnelLineReader
    {
        return new TunnelLineReader($this->app->make($program));
    }
}
