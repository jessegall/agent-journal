<?php

declare(strict_types=1);

namespace Tests\Deprecated\Unit\Drivers;

use App\Deprecated\Drivers\Codex\CodexDriver;
use App\Deprecated\Drivers\Dtos\DriverContext;
use App\Deprecated\Drivers\Dtos\DriverInput;
use App\Deprecated\Drivers\Enums\DriverFrameType;
use Tests\Deprecated\Support\Drivers\DriverRecording;
use Tests\Deprecated\TestCase;

/**
 * A kept Codex, played from real recordings of its app server: the opened thread makes it ready, each started turn is
 * accepted and completes or fails as interrupted in one process, a resumed thread remembers the first, and a thread it
 * cannot resume fails with the reason Codex gives.
 */
final class CodexAppServerProtocolTest extends TestCase
{
    private const string THREAD = '00000000-0000-4000-8000-000000000002';

    public function test_a_kept_generation_runs_two_turns_and_an_interrupted_one_and_a_resumed_one_remembers(): void
    {
        $driver = $this->app->make(CodexDriver::class);
        $recording = DriverRecording::of('codex-app-server.jsonl');

        $first = $recording->framesOf($driver, 'first', $this->context(isResumed: false));
        $resumed = $recording->framesOf($driver, 'resumed', $this->context(isResumed: true));

        $this->assertSame(
            [
                [DriverFrameType::Ready, self::THREAD],
                [DriverFrameType::PromptAccepted, '00000000-0000-4000-8000-000000000003'],
                [DriverFrameType::Completed, ''],
                [DriverFrameType::PromptAccepted, '00000000-0000-4000-8000-000000000005'],
                [DriverFrameType::Completed, ''],
                [DriverFrameType::PromptAccepted, '00000000-0000-4000-8000-000000000007'],
                [DriverFrameType::Failed, 'interrupted'],
            ],
            $first,
        );
        $this->assertSame(
            [
                [DriverFrameType::Ready, self::THREAD],
                [DriverFrameType::PromptAccepted, '00000000-0000-4000-8000-000000000009'],
                [DriverFrameType::Completed, ''],
            ],
            $resumed,
        );
        $this->assertCount(1, $recording->linesOf('first', 'pid'));
    }

    public function test_a_turn_streams_its_reasoning_summary_before_it_completes(): void
    {
        $driver = $this->app->make(CodexDriver::class);

        $recording = DriverRecording::of('codex-app-server-thinking.jsonl');

        $frames = $recording->framesOf($driver, 'thinking', $this->context(false));

        $types = array_column($frames, 0);
        $this->assertSame(
            [
                DriverFrameType::Ready,
                DriverFrameType::PromptAccepted,
                DriverFrameType::Thinking,
                DriverFrameType::Completed,
            ],
            $types,
        );
        $this->assertNotSame('', $frames[2][1]);
    }

    public function test_the_journal_writes_what_the_recording_wrote(): void
    {
        $driver = $this->app->make(CodexDriver::class);
        $context = $this->context(isResumed: false);
        $recording = DriverRecording::of('codex-app-server.jsonl');
        $written = $recording->linesOf('first', 'in');
        $resumedWritten = $recording->linesOf('resumed', 'in');

        $opening = $driver->open($context);
        $resumedOpening = $driver->open($this->context(isResumed: true));
        $prompt = $driver->prompt('Reply with exactly the word: apple', $context);
        $interrupt = $driver->interrupt($context, '00000000-0000-4000-8000-000000000007');

        $this->assertSame(['initialize', 'initialized', 'thread/start'], array_map($this->methodOf(...), $opening));
        $this->assertSame($this->methodOf($resumedWritten[2]), $this->methodOf($resumedOpening[2]));
        $this->assertSame(json_decode($written[3], true), json_decode($prompt->line, true));
        $this->assertSame(json_decode($written[6], true), json_decode($interrupt->line, true));
    }

    public function test_a_thread_it_cannot_resume_fails_with_the_reason_codex_gives(): void
    {
        $driver = $this->app->make(CodexDriver::class);
        $recording = DriverRecording::of('codex-app-server-lost-thread.jsonl');

        $frames = $recording->framesOf($driver, 'lost', $this->context(isResumed: true));

        $refusal = json_decode($recording->linesOf('lost', 'out')[1], true)['error']['message'];
        $this->assertSame([[DriverFrameType::Failed, $refusal]], $frames);
    }

    private function context(bool $isResumed): DriverContext
    {
        return new DriverContext('session', 'generation', self::THREAD, $isResumed, 'gpt-6-luna', 'low');
    }

    private function methodOf(DriverInput|string $input): string
    {
        $line = $input instanceof DriverInput ? $input->line : $input;

        return json_decode($line, true)['method'];
    }
}
