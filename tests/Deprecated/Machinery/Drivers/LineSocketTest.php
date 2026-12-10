<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Drivers;

use App\Deprecated\Drivers\Dtos\DriverInput;
use App\Deprecated\Drivers\Exceptions\LineSocketLost;
use App\Deprecated\Drivers\Exceptions\LineTooLong;
use App\Deprecated\Drivers\Support\LineSocket;
use Illuminate\Support\Str;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\TestCase;

/**
 * The journal's connection to a kept provider writes each input as one whole line, reads only whole lines back with a
 * partial line kept for its end, refuses a line past the limit and knows when the provider closed its output.
 */
#[TestsMachinery(LineSocket::class)]
final class LineSocketTest extends TestCase
{
    private string $socket;

    /**
     * @var resource
     */
    private $server;

    protected function setUp(): void
    {
        parent::setUp();

        $this->socket = sys_get_temp_dir().'/provider-'.Str::random(8).'.sock';
        $this->server = stream_socket_server("unix://{$this->socket}");
    }

    protected function tearDown(): void
    {
        fclose($this->server);
        @unlink($this->socket);

        parent::tearDown();
    }

    public function test_inputs_go_out_as_lines_and_only_whole_lines_come_back(): void
    {
        $stdio = LineSocket::connect($this->socket, 1);
        $provider = stream_socket_accept($this->server, 1);

        $stdio->writeLine(DriverInput::json(['type' => 'user'])->line);
        $received = fgets($provider);
        fwrite($provider, "{\"type\":\"first\"}\n{\"type\":\"sec");
        $first = $stdio->readLines(1);
        fwrite($provider, "ond\"}\n");
        $second = $stdio->readLines(1);

        $this->assertSame(["{\"type\":\"user\"}\n", ['{"type":"first"}'], ['{"type":"second"}']], [$received, $first, $second]);
    }

    public function test_lines_that_arrive_together_are_each_read_in_turn(): void
    {
        $stdio = LineSocket::connect($this->socket, 1);
        $provider = stream_socket_accept($this->server, 1);

        fwrite($provider, "{\"type\":\"first\"}\n{\"type\":\"second\"}\n{\"type\":\"third\"}\n");
        $first = $stdio->readLine(1);
        $second = $stdio->readLine(1);
        $rest = $stdio->readLines(1);

        $this->assertSame(['{"type":"first"}', '{"type":"second"}', ['{"type":"third"}']], [$first, $second, $rest]);
    }

    public function test_a_line_past_the_limit_is_refused_and_a_closed_provider_is_lost(): void
    {
        $stdio = LineSocket::connect($this->socket, 1);
        $provider = stream_socket_accept($this->server, 1);
        stream_set_blocking($provider, false);

        $tooLong = str_repeat('x', LineSocket::LINE_BYTE_LIMIT + 1);

        $this->assertThrows(fn () => $this->feed($provider, $stdio, $tooLong), LineTooLong::class);

        fclose($provider);

        $this->assertThrows(fn () => $stdio->readLines(1), LineSocketLost::class);
    }

    public function test_a_socket_that_is_never_served_is_lost(): void
    {
        $this->assertThrows(fn () => LineSocket::connect("{$this->socket}.missing", 0.2), LineSocketLost::class);
    }

    /**
     * Writes the bytes as the provider would, a socket buffer at a time, reading between the writes.
     *
     * @param  resource  $provider
     */
    private function feed($provider, LineSocket $stdio, string $bytes): void
    {
        while ($bytes !== '') {
            $written = (int) fwrite($provider, $bytes);
            $bytes = substr($bytes, $written);
            $stdio->readLines(0.01);
        }

        for ($read = 0; $read < 100; $read++) {
            $stdio->readLines(0.01);
        }
    }
}
