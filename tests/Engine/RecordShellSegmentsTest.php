<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Shell\Commands\RecordShellSegments\RecordShellSegmentsCommand;
use App\Engine\Shell\Segments\ShellSegmentCache;
use App\Engine\Shell\Wrapping\Data\WrappedSegmentData;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;
use Tests\Support\FindsShellSegments;

#[CommandTest(RecordShellSegmentsCommand::class)]
final class RecordShellSegmentsTest extends EngineTestCase
{
    use FindsShellSegments;

    private const string FIRST_ID = '01M9MCQ7XKAE84GJKJ86Z3DTC1';

    private const string SECOND_ID = '01M9MCQ7XKAE84GJKJ86Z3DTC2';

    private const string COMMAND = 'npm test';

    public function test_a_tool_calls_segments_are_kept_for_the_actor_none_started(): void
    {
        $actorId = $this->actor()->actorId();

        $segments = [
            WrappedSegmentData::from([
                'id' => self::FIRST_ID,
                'text' => 'npm ci',
            ]),
            WrappedSegmentData::from([
                'id' => self::SECOND_ID,
                'text' => self::COMMAND,
            ]),
        ];

        $this->dispatch(new RecordShellSegmentsCommand($actorId, 'toolu_1', self::COMMAND, self::COMMAND, $segments));

        $cache = $this->app->make(ShellSegmentCache::class);

        $this->assertSame($actorId, $cache->actorOf(self::FIRST_ID)->get());
        $this->assertSame($actorId, $cache->actorOf(self::SECOND_ID)->get());
        $this->assertTrue($this->runningSegmentOf($actorId, 'npm ci')->isEmpty());
        $this->assertSame(self::COMMAND, $cache->lineOf($actorId, self::COMMAND)->get());
        $this->assertTrue($cache->lineOf($actorId, 'ls')->isEmpty());
    }

    public function test_a_tool_call_without_kept_segments_has_none(): void
    {
        $this->assertTrue($this->app->make(ShellSegmentCache::class)->actorOf('seg_unknown')->isEmpty());
    }
}
