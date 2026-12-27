<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Http\BoundedStream;
use App\Engine\Http\Exceptions\StreamLimitExceeded;
use GuzzleHttp\Psr7\Utils;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(BoundedStream::class)]
final class BoundedStreamTest extends EngineTestCase
{
    public function test_a_stream_of_exactly_the_limit_is_read_whole(): void
    {
        $stream = new BoundedStream(Utils::streamFor('12345678'), 8);

        $this->assertSame('12345', $stream->read(5));
        $this->assertSame('678', $stream->read(5));
        $this->assertEmpty($stream->read(5));
        $this->assertTrue($stream->eof());
    }

    public function test_one_byte_more_is_refused_before_it_is_given(): void
    {
        $stream = new BoundedStream(Utils::streamFor('123456789'), 8);

        $this->assertSame('12345', $stream->read(5));

        $this->expectException(StreamLimitExceeded::class);

        $stream->read(5);
    }
}
