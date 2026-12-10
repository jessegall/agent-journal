<?php

declare(strict_types=1);

namespace Tests\Deprecated\Unit\Docker;

use App\Engine\Docker\Support\DockerLogText;
use PHPUnit\Framework\TestCase;

/**
 * A container's log as Docker sends it reads as its plain text: each frame's header goes and its bytes stay.
 */
final class DockerLogTextTest extends TestCase
{
    public function test_a_framed_log_reads_as_its_lines(): void
    {
        $body = (string) file_get_contents(__DIR__.'/../../Fixtures/Docker/container-logs.bin');

        $text = DockerLogText::of($body);

        $this->assertStringStartsNotWith("\x01", $text);
        $this->assertSame(substr($body, 8, 1), $text[0]);
        $this->assertSame(strlen($body) - 16, strlen($text));
    }

    public function test_a_terminal_s_plain_log_stays_as_it_is(): void
    {
        $this->assertSame('ready', DockerLogText::of('ready'));
    }
}
