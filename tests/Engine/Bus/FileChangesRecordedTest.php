<?php

declare(strict_types=1);

namespace Tests\Engine\Bus;

use App\Engine\Drivers\Data\FileChangeData;
use App\Engine\Drivers\Enums\FileChangeType;
use App\Engine\Sessions\Commands\RecordFileChanges\RecordFileChangesCommand;
use App\Engine\Sessions\Data\RecordFileChangesData;
use App\Engine\Sessions\Events\FileChangesRecorded;
use Tests\Engine\Support\RecordsRepeatedEvents;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * Verifies that redelivering the recorded file changes reaches its listeners again.
 */
#[TestSubject(FileChangesRecorded::class)]
final class FileChangesRecordedTest extends EngineTestCase
{
    use RecordsRepeatedEvents;

    public function test_changed_files_that_are_sent_again_reach_every_listener(): void
    {
        $change = new FileChangeData('notes.md', FileChangeType::Update, 1, 0, []);
        $changes = RecordFileChangesData::new([$change]);

        $this->dispatch(new RecordFileChangesCommand($this->startRun('claude'), $changes));

        $this->assertReachesAllAgain(FileChangesRecorded::class);
    }
}
