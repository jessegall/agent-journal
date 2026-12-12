<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Shell\Commands\RecordShellSegments\RecordShellSegmentsCommand;
use App\Engine\Shell\Segments\ShellSegmentCache;
use App\Engine\Shell\Wrapping\Data\WrappedSegmentData;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;

#[EngineTest(RecordShellSegmentsCommand::class)]
final class RecordShellSegmentsTest extends EngineTestCase
{
    private const string COMMAND = 'npm test';

    public function test_a_tool_calls_segments_are_kept_for_the_actor_none_started(): void
    {
        $actorId = $this->actor()->getKey();
        $segments = [new WrappedSegmentData('seg_a', 'npm ci'), new WrappedSegmentData('seg_b', self::COMMAND)];

        $this->dispatch(new RecordShellSegmentsCommand($actorId, 'toolu_1', self::COMMAND, self::COMMAND, $segments));

        $cache = $this->app->make(ShellSegmentCache::class);
        $kept = $cache->segmentsOf('toolu_1');
        $this->assertSame(['seg_a', 'seg_b'], array_map(fn ($segment) => $segment->id, $kept));
        $this->assertTrue($kept[0]->startedAt->isEmpty());
        $this->assertSame($actorId, $cache->actorOf('seg_b')->get());
        $this->assertSame(self::COMMAND, $cache->lineOf($actorId, self::COMMAND)->get());
        $this->assertTrue($cache->lineOf($actorId, 'ls')->isEmpty());
    }

    public function test_a_tool_call_without_kept_segments_has_none(): void
    {
        $this->assertSame([], $this->app->make(ShellSegmentCache::class)->segmentsOf('toolu_unknown'));
        $this->assertTrue($this->app->make(ShellSegmentCache::class)->actorOf('seg_unknown')->isEmpty());
    }
}
