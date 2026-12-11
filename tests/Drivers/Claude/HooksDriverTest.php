<?php

declare(strict_types=1);

namespace Tests\Drivers\Claude;

use App\Drivers\Claude\HooksDriver;
use App\Engine\Drivers\DriverStart;
use App\Engine\Drivers\Enums\DriverExitReason;
use App\Engine\Drivers\Enums\DriverOutputType;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Engine\Testing\RecordedProgram;
use PhpOption\None;
use Tests\Drivers\RecordedEvents;

#[Tests(HooksDriver::class)]
final class HooksDriverTest extends EngineTestCase
{
    private const string SESSION = '00000000-0000-4000-8000-000000000001';

    public function test_the_first_prompt_names_the_session_and_the_next_resumes_it(): void
    {
        $program = RecordedProgram::fromFile(base_path('tests/Recordings/Drivers/claude-hooks.jsonl'));
        $events = new RecordedEvents();
        $driver = new HooksDriver($program);

        $run = $driver->start(new DriverStart(None::create(), 'haiku', None::create(), '/work', None::create(), self::SESSION), $events);
        $run->send('Reply with exactly the word: apple');
        $run->send('Now reply with exactly the word: banana');
        $run->stop();
        $run->stop();

        $this->assertSame(['apple', 'apple', 'banana', 'banana'], $events->texts);
        $this->assertSame([DriverOutputType::TurnCompleted, DriverOutputType::TurnCompleted], $events->turnEnds);
        $this->assertSame([DriverExitReason::Stopped], $events->exits);
        $this->assertSame(self::SESSION, $run->sessionId());
    }
}
