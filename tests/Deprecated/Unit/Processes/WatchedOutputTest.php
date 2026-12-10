<?php

declare(strict_types=1);

namespace Tests\Deprecated\Unit\Processes;

use App\Deprecated\Processes\Exceptions\WatchedStartFailed;
use App\Deprecated\Processes\Support\Docker\ExecFrameCollector;
use App\Deprecated\Processes\Watched\WatchedHandshake;
use Tests\Deprecated\TestCase;

/**
 * A watched exec's real attached output, recorded from the agent daemon, is read back the same whatever pieces it
 * arrives in: its frames whole and in order, the process group's id taken from the first line of standard output and
 * kept out of it, and a first line that is no id refused.
 */
final class WatchedOutputTest extends TestCase
{
    /**
     * The output of ls / /journal-missing run with ExecStart::watched in the test driver image.
     */
    private const string RECORDING = 'tests/Deprecated/Fixtures/Docker/watched-exec-output.bin';

    /**
     * What ls printed of the root folder in the recording.
     */
    private const string LISTED = "/:\nbin\n";

    public function test_the_output_reads_the_same_in_any_pieces(): void
    {
        $recording = (string) file_get_contents(base_path(self::RECORDING));

        foreach ([1, 3, 8, 64, 4096] as $pieceLength) {
            $this->assertSame([14, self::LISTED, 'ls:'], $this->readInPieces($recording, $pieceLength));
        }
    }

    public function test_a_first_line_that_is_no_group_id_is_refused(): void
    {
        $handshake = new WatchedHandshake();

        $this->expectException(WatchedStartFailed::class);

        $handshake->read("sh: 1: setsid: not found\n", fn (int $group) => null);
    }

    public function test_an_output_that_ends_before_the_group_id_is_refused(): void
    {
        $handshake = new WatchedHandshake();
        $handshake->read('12', fn (int $group) => null);

        $this->expectExceptionObject(WatchedStartFailed::silent());

        $handshake->assertRead();
    }

    /**
     * The group id, the start of standard output and the start of standard error, read from pieces of one length.
     *
     * @param  positive-int  $pieceLength
     * @return array{int, string, string}
     */
    private function readInPieces(string $recording, int $pieceLength): array
    {
        $frames = new ExecFrameCollector();
        $handshake = new WatchedHandshake();
        $groups = [];
        $output = ['', ''];

        foreach (str_split($recording, $pieceLength) as $piece) {
            foreach ($frames->add($piece) as $frame) {
                $output[(int) $frame->isStandardError()] .= $frame->isStandardError()
                    ? $frame->bytes
                    : $handshake->read($frame->bytes, function (int $group) use (&$groups): void {
                        $groups[] = $group;
                    });
            }
        }

        $this->assertFalse($frames->hasPartialFrame());
        $this->assertCount(1, $groups);

        return [$groups[0], substr($output[0], 0, 7), substr($output[1], 0, 3)];
    }
}
