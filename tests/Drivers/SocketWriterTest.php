<?php

declare(strict_types=1);

namespace Tests\Drivers;

use App\Drivers\Contracts\ProgramSocket;
use App\Drivers\Exceptions\ProgramUnreachable;
use App\Drivers\SocketTerminal;
use App\Drivers\SocketWriter;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use Closure;
use Override;

#[EngineTest(SocketWriter::class)]
final class SocketWriterTest extends EngineTestCase
{
    /**
     * How often the prompt is repeated to be longer than a socket takes at once.
     */
    private const int PROMPT_REPEATS = 130_000;

    /**
     * What the program read so far.
     */
    private string $read = '';

    public function test_a_prompt_the_terminal_takes_in_parts_is_typed_whole(): void
    {
        [$writing, $reading] = $this->socketPair();

        $prompt = str_repeat('Run the tests. ', self::PROMPT_REPEATS);
        $terminal = new SocketTerminal($this->socketOn($writing, fn () => $this->readAllOf($reading)));

        $terminal->type($prompt);

        $this->readAllOf($reading);

        $this->assertTrue($prompt === $this->read);
    }

    public function test_a_prompt_the_terminal_stops_taking_is_refused(): void
    {
        [$writing, $reading] = $this->socketPair();

        $this->expectExceptionObject(ProgramUnreachable::writeFailed());

        new SocketTerminal($this->socketOn($writing))->type(str_repeat('Run the tests. ', self::PROMPT_REPEATS));

        fclose($reading);
    }

    public function test_the_end_of_the_input_is_refused_on_what_is_no_open_socket(): void
    {
        $this->expectExceptionObject(ProgramUnreachable::writeFailed());

        new SocketWriter($this->socketOn(fopen('php://memory', 'w')))->end();
    }

    /**
     * Two ends of one socket that never wait for each other.
     *
     * @return array{resource, resource}
     */
    private function socketPair(): array
    {
        $pair = stream_socket_pair(STREAM_PF_UNIX, STREAM_SOCK_STREAM, 0);

        stream_set_blocking($pair[0], false);
        stream_set_blocking($pair[1], false);

        return $pair;
    }

    /**
     * Keeps everything that waits at this end of the socket.
     *
     * @param  resource  $end
     */
    private function readAllOf($end): void
    {
        $this->read .= stream_get_contents($end);
    }

    /**
     * The program's socket on the stream, which first does the work each time it is asked for the stream.
     *
     * @param  resource  $stream
     * @param  Closure(): void  $work
     * @return ProgramSocket
     */
    private function socketOn($stream, Closure $work = static function (): void {}): ProgramSocket
    {
        return new readonly class($stream, $work) implements ProgramSocket
        {
            /**
             * @param  resource  $stream
             * @param  Closure(): void  $work
             */
            public function __construct(private mixed $stream, private Closure $work) {}

            #[Override]
            public function stream()
            {
                ($this->work)();

                return $this->stream;
            }

            #[Override]
            public function close(): void
            {
                fclose($this->stream);
            }
        };
    }
}
