<?php

declare(strict_types=1);

namespace Tests\Drivers;

use App\Drivers\Jobs\RemoveFilesOfPrunedProcess;
use App\Drivers\Jobs\RemoveFilesOfRetiredActor;
use App\Drivers\Listeners\ClearFilesOfGoneRecord;
use App\Engine\Shell\Events\ProcessesPruned;
use App\Events\ActorRetired;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\ListenerTest;
use Tests\Support\EngineTestCase;

#[ListenerTest(ClearFilesOfGoneRecord::class)]
final class ClearFilesOfGoneRecordTest extends EngineTestCase
{
    private const string RECORD_ID = '01JRECORDAAAAAAAAAAAAAAAAA';

    public function test_the_files_of_an_actor_that_works_no_more_are_removed(): void
    {
        Queue::fake();

        event(new ActorRetired(self::RECORD_ID));

        Queue::assertPushed(
            RemoveFilesOfRetiredActor::class,
            static fn (RemoveFilesOfRetiredActor $job): bool => $job->actorId === self::RECORD_ID,
        );
        Queue::assertNotPushed(RemoveFilesOfPrunedProcess::class);
    }

    public function test_the_files_of_deleted_processes_are_removed(): void
    {
        Queue::fake();

        event(new ProcessesPruned([self::RECORD_ID]));

        Queue::assertPushed(
            RemoveFilesOfPrunedProcess::class,
            static fn (RemoveFilesOfPrunedProcess $job): bool => $job->processIds === [self::RECORD_ID],
        );
        Queue::assertNotPushed(RemoveFilesOfRetiredActor::class);
    }
}
