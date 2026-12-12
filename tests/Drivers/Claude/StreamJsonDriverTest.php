<?php

declare(strict_types=1);

namespace Tests\Drivers\Claude;

use App\Drivers\Claude\Effort;
use App\Drivers\Claude\Model;
use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Drivers\DriverStartOptions;
use App\Engine\Drivers\Enums\DriverExitReason;
use App\Engine\Drivers\Enums\DriverOutputType;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Engine\Testing\RecordedProgram;
use PhpOption\None;
use PhpOption\Some;
use Tests\Drivers\RecordedEvents;

#[Tests(StreamJsonDriver::class)]
final class StreamJsonDriverTest extends EngineTestCase
{
    private const string SESSION = '00000000-0000-4000-8000-000000000001';

    public function test_two_turns_are_answered_and_a_third_is_stopped(): void
    {
        $launcher = RecordedProgram::fromFile(base_path('tests/Recordings/Drivers/claude-stream-json.jsonl'));
        $events = new RecordedEvents();
        $driver = new StreamJsonDriver($launcher);

        $run = $driver->start(new DriverStartOptions(None::create(), Model::Haiku, None::create(), '/work', None::create(), self::SESSION), $events);
        $run->send('Reply with exactly the word: apple');
        $run->send('Reply with exactly the word: banana');
        $run->send('Count slowly from 1 to 200, one number per line.');
        $run->stop();
        $run->stop();

        $this->assertSame(['apple', 'apple', 'banana', 'banana'], array_slice($events->texts, 0, 4));
        $this->assertSame([DriverOutputType::TurnCompleted, DriverOutputType::TurnCompleted, DriverOutputType::TurnFailed], $events->turnEnds);
        $this->assertSame([DriverExitReason::Stopped], $events->exits);
    }

    public function test_a_resumed_session_starts_with_resume(): void
    {
        $launcher = RecordedProgram::fromFile(base_path('tests/Recordings/Drivers/claude-stream-json.jsonl'));
        $driver = new StreamJsonDriver($launcher);
        $driver->start(new DriverStartOptions(None::create(), Model::Haiku, None::create(), '/work', None::create(), self::SESSION), new RecordedEvents());

        $driver->start(new DriverStartOptions(None::create(), Model::Haiku, None::create(), '/work', new Some(self::SESSION), 'unused'), new RecordedEvents());

        $this->assertSame(['--resume', self::SESSION], array_slice($launcher->launches[1]->arguments, -2));
    }

    public function test_an_effort_is_passed_to_claude(): void
    {
        $launcher = RecordedProgram::fromFile(base_path('tests/Recordings/Drivers/claude-stream-json-effort.jsonl'));
        $driver = new StreamJsonDriver($launcher);

        $driver->start(new DriverStartOptions(None::create(), Model::Haiku, new Some(Effort::High), '/work', None::create(), self::SESSION), new RecordedEvents());

        $arguments = $launcher->launches[0]->arguments;
        $effortAt = array_search('--effort', $arguments, true);
        $this->assertSame('high', $arguments[$effortAt + 1]);
    }
}
