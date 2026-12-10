<?php

declare(strict_types=1);

namespace Tests\Deprecated\Unit\Drivers;

use App\Deprecated\Drivers\Claude\ClaudeDriver;
use App\Deprecated\Drivers\Dtos\DriverContext;
use App\Deprecated\Drivers\Enums\DriverFrameType;
use Tests\Deprecated\Support\Drivers\DriverRecording;
use Tests\Deprecated\TestCase;

/**
 * A kept Claude Code, played from a real recording of Claude Code 2.1.336 on Haiku: its handshake makes it ready, each
 * prompt it replays is accepted, each result ends its turn with the exact answer or the interrupt's failure, one
 * process runs every turn, and a resumed generation remembers the first.
 */
final class ClaudeStreamProtocolTest extends TestCase
{
    private const string RESUME_ID = '00000000-0000-4000-8000-000000000001';

    public function test_a_kept_generation_runs_two_turns_and_an_interrupted_one_and_a_resumed_one_remembers(): void
    {
        $driver = $this->app->make(ClaudeDriver::class);
        $recording = DriverRecording::of('claude-code-stream.jsonl');

        $first = $recording->framesOf($driver, 'first', $this->context(isResumed: false));
        $resumed = $recording->framesOf($driver, 'resumed', $this->context(isResumed: true));

        $this->assertSame(
            [
                [DriverFrameType::Ready, self::RESUME_ID],
                [DriverFrameType::PromptAccepted, ''],
                [DriverFrameType::Completed, 'apple'],
                [DriverFrameType::PromptAccepted, ''],
                [DriverFrameType::Completed, 'banana'],
                [DriverFrameType::PromptAccepted, ''],
                [DriverFrameType::Failed, 'error_during_execution'],
            ],
            $first,
        );
        $this->assertSame(
            [
                [DriverFrameType::Ready, self::RESUME_ID],
                [DriverFrameType::PromptAccepted, ''],
                [DriverFrameType::Completed, 'apple'],
            ],
            $resumed,
        );
        $this->assertCount(1, $recording->linesOf('first', 'pid'));
    }

    public function test_a_turn_streams_its_summarized_thinking_before_its_result(): void
    {
        $driver = $this->app->make(ClaudeDriver::class);

        $recording = DriverRecording::of('claude-code-thinking.jsonl');

        $frames = $recording->framesOf($driver, 'thinking', $this->context(false));

        $types = array_column($frames, 0);
        $thinking = array_keys($types, DriverFrameType::Thinking, true);
        $this->assertSame([DriverFrameType::Ready, DriverFrameType::PromptAccepted], array_slice($types, 0, 2));
        $this->assertCount(13, $thinking);
        $this->assertSame([DriverFrameType::Completed, '12:25'], end($frames));
        $this->assertSame(range(2, 14), $thinking);
    }

    public function test_the_journal_writes_what_the_recording_wrote(): void
    {
        $driver = $this->app->make(ClaudeDriver::class);
        $context = $this->context(isResumed: false);
        $written = DriverRecording::of('claude-code-stream.jsonl')->linesOf('first', 'in');

        $handshake = $driver->open($context)[0];
        $prompt = $driver->prompt('Reply with exactly the word: apple', $context);
        $interrupt = $driver->interrupt($context, 'turn');

        $this->assertSame($this->shapeOf($written[0]), $this->shapeOf($handshake->line));
        $this->assertSame(json_decode($written[1], true), json_decode($prompt->line, true));
        $this->assertSame($this->shapeOf($written[4]), $this->shapeOf($interrupt->line));
    }

    public function test_the_command_runs_the_recorded_stream_and_starts_or_resumes_the_providers_session(): void
    {
        $driver = $this->app->make(ClaudeDriver::class);
        $argv = DriverRecording::of('claude-code-stream.jsonl')->linesOf('first', 'argv');

        $first = $driver->protocolCommand($this->context(isResumed: false));
        $resumed = $driver->protocolCommand($this->context(isResumed: true));
        $recorded = json_decode($argv[0], true);

        $this->assertSame(array_slice($recorded, 0, 8), array_slice($first, 5, 8));
        $this->assertSame(['--session-id', self::RESUME_ID], array_slice($first, -2));
        $this->assertSame(['--resume', self::RESUME_ID], array_slice($resumed, -2));
    }

    private function context(bool $isResumed): DriverContext
    {
        return new DriverContext('session', 'generation', self::RESUME_ID, $isResumed, 'haiku', 'low');
    }

    /**
     * A control request without its id, which only pairs it with its reply.
     *
     * @return array<string, mixed>
     */
    private function shapeOf(string $line): array
    {
        $request = json_decode($line, true);
        unset($request['request_id']);

        return $request;
    }
}
