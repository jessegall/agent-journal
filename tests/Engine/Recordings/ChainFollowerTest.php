<?php

declare(strict_types=1);

namespace Tests\Engine\Recordings;

use App\Engine\Bus\Contracts\MessageRecorder;
use App\Engine\Options\Option;
use App\Engine\Recordings\ChainFollower;
use App\Engine\Recordings\Enums\RecordedType;
use App\Engine\Sessions\TurnQueue;
use Illuminate\Contracts\Queue\Job;
use Illuminate\Queue\Events\JobProcessed;
use Illuminate\Queue\Events\JobQueueing;
use Tests\Engine\Fixtures\BoxStocked;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\Journal\MemoryRecordedLines;

#[TestSubject(ChainFollower::class)]
final class ChainFollowerTest extends EngineTestCase
{
    public function test_a_queued_job_belongs_to_its_chain_until_it_ends_for_good(): void
    {
        $lines = $this->journal->recordChains();

        $this->during(function (): void {
            $this->queue('redis', 'job');
            $this->end('job', isReleased: true);
            $this->end('job', isReleased: false);
        });

        $this->assertSame([
            [RecordedType::Event, ''],
            [RecordedType::JobQueued, 'job'],
            [RecordedType::JobEnded, 'job'],
            [RecordedType::StepEnded, ''],
        ], self::typesOf($lines));
    }

    public function test_a_turn_of_an_agent_and_a_job_of_no_chain_are_not_followed(): void
    {
        $lines = $this->journal->recordChains();

        $this->queue('redis', 'of nothing');
        $this->during(fn () => $this->queue(TurnQueue::CONNECTION, 'turn'));

        $this->assertSame([[RecordedType::Event, ''], [RecordedType::StepEnded, '']], self::typesOf($lines));
    }

    /**
     * @param  \Closure(): mixed  $work
     */
    private function during(\Closure $work): void
    {
        $this->app->make(MessageRecorder::class)->during(new BoxStocked('01abc'), $work);
    }

    private function queue(string $connection, string $id): void
    {
        $payload = json_encode(['uuid' => $id, 'displayName' => 'PackBox'], JSON_THROW_ON_ERROR);

        event(new JobQueueing($connection, 'default', 'PackBox', $payload, null));
    }

    private function end(string $id, bool $isReleased): void
    {
        $job = $this->createStub(Job::class);

        $job->method('uuid')->willReturn($id);
        $job->method('resolveName')->willReturn('PackBox');
        $job->method('isReleased')->willReturn($isReleased);

        event(new JobProcessed('redis', $job));
    }

    /**
     * Each line that waits, as its type and the id of its job.
     *
     * @return list<array{RecordedType, string}>
     */
    private static function typesOf(MemoryRecordedLines $lines): array
    {
        $types = [];
        $line = $lines->take('test', 1);

        while ($line->isDefined()) {
            $id = Option::fromArraysValue($line->get()->values, 'jobId')->getOrElse('');
            $types[] = [$line->get()->type, $id];

            $line = $lines->take('test', 1);
        }

        return $types;
    }
}
