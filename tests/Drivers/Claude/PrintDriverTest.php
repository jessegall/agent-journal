<?php

declare(strict_types=1);

namespace Tests\Drivers\Claude;

use App\Drivers\Claude\Effort;
use App\Drivers\Claude\Model;
use App\Drivers\Claude\PrintDriver;
use App\Engine\Drivers\Contracts\ProgramLauncher;
use App\Engine\Drivers\DriverStartOptions;
use App\Engine\Drivers\Enums\DriverExitReason;
use App\Engine\Drivers\Enums\DriverOutputType;
use App\Engine\Drivers\PromptDelivery;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Engine\Testing\RecordedProgram;
use RuntimeException;
use Tests\Drivers\CountedDelivery;
use Tests\Drivers\EventRecorder;

#[Tests(PrintDriver::class)]
final class PrintDriverTest extends EngineTestCase
{
    private const string SESSION = '00000000-0000-4000-8000-000000000001';

    public function test_the_first_prompt_names_the_session_and_the_next_resumes_it(): void
    {
        $launcher = RecordedProgram::fromFile(base_path('tests/Recordings/Drivers/claude-hooks.jsonl'));
        $events = new EventRecorder();
        $driver = new PrintDriver($launcher);

        $run = $driver->start(new DriverStartOptions('01JACTORAAAAAAAAAAAAAAAAAA', Model::Haiku, '/work', self::SESSION, accountId: None::create(), effort: None::create(), resumedSessionId: None::create()), $events);

        $run->send('Reply with exactly the word: apple', PromptDelivery::unfollowed());
        $run->send('Now reply with exactly the word: banana', PromptDelivery::unfollowed());

        $run->stop();
        $run->stop();

        $this->assertSame(['apple', 'apple', 'banana', 'banana'], $events->texts);
        $this->assertSame([DriverOutputType::TurnCompleted, DriverOutputType::TurnCompleted], $events->turnEnds);
        $this->assertSame([DriverExitReason::Stopped], $events->exits);
        $this->assertSame(self::SESSION, $run->sessionId());
    }

    public function test_a_prompt_whose_program_never_started_is_never_taken(): void
    {
        $counted = new CountedDelivery();
        $launcher = $this->createStub(ProgramLauncher::class);

        $launcher->method('start')->willThrowException(new RuntimeException('The image is gone.'));

        $run = new PrintDriver($launcher)->start(new DriverStartOptions('01JACTORAAAAAAAAAAAAAAAAAA', Model::Haiku, '/work', self::SESSION, accountId: None::create(), effort: None::create(), resumedSessionId: None::create()), new EventRecorder());

        $this->assertThrows(static fn () => $run->send('Reply with exactly the word: apple', $counted->delivery()), RuntimeException::class);
        $this->assertSame([], $counted->moments);
    }

    public function test_an_effort_is_passed_to_claude(): void
    {
        $launcher = RecordedProgram::fromFile(base_path('tests/Recordings/Drivers/claude-hooks-effort.jsonl'));
        $run = new PrintDriver($launcher)->start(new DriverStartOptions('01JACTORAAAAAAAAAAAAAAAAAA', Model::Haiku, '/work', self::SESSION, accountId: None::create(), effort: new Some(Effort::High), resumedSessionId: None::create()), new EventRecorder());

        $run->send('Reply with exactly the word: apple', PromptDelivery::unfollowed());

        $this->assertContains('--effort', $launcher->starts[0]->arguments);
    }
}
