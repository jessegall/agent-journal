<?php

declare(strict_types=1);

namespace Tests\Deprecated\Unit\Processes;

use App\Deprecated\Processes\Contracts\ShellCommandParser;
use App\Deprecated\Processes\Exceptions\ProcessesServiceMissing;
use App\Deprecated\Processes\RequiredServiceSet;
use Illuminate\Container\Container;
use PHPUnit\Framework\TestCase;

/**
 * Start-up fails by name when a service every shell command depends on is unbound; nothing falls back to a parser or
 * runner that lets commands through.
 */
final class RequiredServicesTest extends TestCase
{
    public function test_an_unbound_parser_stops_start_up_by_name(): void
    {
        $this->expectException(ProcessesServiceMissing::class);
        $this->expectExceptionMessage(ShellCommandParser::class);

        RequiredServiceSet::assertBound(new Container());
    }
}
