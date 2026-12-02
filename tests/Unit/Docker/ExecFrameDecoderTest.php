<?php

declare(strict_types=1);

namespace Tests\Unit\Docker;

use App\Docker\Exceptions\DockerStreamFailed;
use App\Docker\ExecFrameDecoder;
use App\Docker\Values\ExecFrame;
use App\Processes\Enums\OutputStream;
use Tests\TestCase;

/**
 * An attached exec's frames are read as they come: a frame split over reads waits whole, the two streams stay
 * apart, and a stream that ends in a frame or names stdin fails.
 */
final class ExecFrameDecoderTest extends TestCase
{
    public function test_frames_split_over_reads_come_whole_and_keep_their_streams(): void
    {
        $decoder = new ExecFrameDecoder('exec');
        $bytes = self::frame(1, "out\n").self::frame(2, 'err');

        $first = $decoder->feed(substr($bytes, 0, 10));
        $rest = $decoder->feed(substr($bytes, 10));
        $decoder->finish();

        $this->assertEquals(
            [[], [new ExecFrame(OutputStream::Stdout, "out\n"), new ExecFrame(OutputStream::Stderr, 'err')]],
            [$first, $rest],
        );
    }

    public function test_a_stream_that_ends_inside_a_frame_fails(): void
    {
        $decoder = new ExecFrameDecoder('exec');
        $decoder->feed(substr(self::frame(1, 'cut short'), 0, 12));

        $this->expectException(DockerStreamFailed::class);
        $decoder->finish();
    }

    public function test_a_frame_of_stdin_fails(): void
    {
        $this->expectException(DockerStreamFailed::class);
        new ExecFrameDecoder('exec')->feed(self::frame(0, 'input'));
    }

    private static function frame(int $stream, string $bytes): string
    {
        return pack('CxxxN', $stream, strlen($bytes)).$bytes;
    }
}
