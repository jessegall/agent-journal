<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Shell\Commands\RecordShellSegments\RecordShellSegmentsCommand;
use App\Engine\Shell\Segments\ShellSegmentCache;
use App\Engine\Shell\Wrapping\Data\WrappedSegmentData;
use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;

#[CommandTest(RecordShellSegmentsCommand::class)]
final class RecordShellSegmentsTest extends EngineTestCase
{
    private const string FIRST_ID = '01M9MCQ7XKAE84GJKJ86Z3DTC1';

    private const string SECOND_ID = '01M9MCQ7XKAE84GJKJ86Z3DTC2';

    private const string COMMAND = 'npm test';

    public function test_a_tool_calls_segments_are_kept_for_the_actor_none_started(): void
    {
        $actorId = $this->actor()->getKey();

        $segments = [
            WrappedSegmentData::from(['id' => self::FIRST_ID, 'text' => 'npm ci']),
            WrappedSegmentData::from(['id' => self::SECOND_ID, 'text' => self::COMMAND]),
        ];

        $this->dispatch(new RecordShellSegmentsCommand($actorId, 'toolu_1', self::COMMAND, self::COMMAND, $segments));

        $cache = $this->app->make(ShellSegmentCache::class);
        $kept = $cache->segmentsOf('toolu_1');

        $this->assertSame([self::FIRST_ID, self::SECOND_ID], array_map(fn ($segment) => $segment->id, $kept));
        $this->assertTrue($kept[0]->startedAt->isEmpty());
        $this->assertSame($actorId, $cache->actorOf(self::SECOND_ID)->get());
        $this->assertSame(self::COMMAND, $cache->lineOf($actorId, self::COMMAND)->get());
        $this->assertTrue($cache->lineOf($actorId, 'ls')->isEmpty());
    }

    public function test_a_tool_call_without_kept_segments_has_none(): void
    {
        $this->assertSame([], $this->app->make(ShellSegmentCache::class)->segmentsOf('toolu_unknown'));
        $this->assertTrue($this->app->make(ShellSegmentCache::class)->actorOf('seg_unknown')->isEmpty());
    }
}
