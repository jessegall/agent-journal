<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Drivers\Data\FileChangeData;
use App\Engine\Drivers\Data\FileChangeEntryData;
use App\Engine\Drivers\Enums\FileChangeType;
use App\Engine\Options\None;
use App\Engine\Publishing\Jobs\CompareEachPublication;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\RecordFileChanges\RecordFileChangesCommand;
use App\Engine\Sessions\Data\RecordFileChangesData;
use App\Engine\Sessions\Events\FileChangesRecorded;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Illuminate\Support\Facades\Queue;

#[CommandTest(RecordFileChangesCommand::class)]
final class RecordFileChangesTest extends EngineTestCase
{
    public function test_each_reported_change_is_kept_under_the_run(): void
    {
        $actorId = $this->actor()->actorId();

        $run = $this->dispatch(
            new CreateDriverRunCommand(
                $actorId,
                'chat',
                DriverRun::hashOf('token'),
                StreamJsonDriver::class,
                workingFolder: None::create(),
            ),
        );

        $entries = [FileChangeEntryData::from([
            'type' => FileChangeEntryData::ADDED,
            'text' => 'new line',
        ])];

        $changes = [
            new FileChangeData('notes.md', FileChangeType::Update, 1, 0, $entries),
            new FileChangeData('docs/new.md', FileChangeType::Move, 0, 0, [], 'old.md'),
        ];

        $this->recordEvents();

        $this->dispatch(new RecordFileChangesCommand($run->id, RecordFileChangesData::new($changes)));

        $this->assertDatabaseHas('driver_run_file_changes', [
            'driver_run_id' => $run->id,
            'path' => 'notes.md',
            'added' => 1,
        ]);

        $this->assertDatabaseHas('driver_run_file_changes', [
            'path' => 'docs/new.md',
            'moved_from' => 'old.md',
            'type' => 'move',
        ]);

        $this->assertRaised(FileChangesRecorded::class);
    }

    public function test_changed_files_start_a_comparison_of_each_agent_with_its_version_in_use(): void
    {
        Queue::fake([CompareEachPublication::class]);

        $actorId = $this->actor()->actorId();

        $run = $this->dispatch(
            new CreateDriverRunCommand(
                $actorId,
                'chat',
                DriverRun::hashOf('token'),
                StreamJsonDriver::class,
                workingFolder: None::create(),
            ),
        );

        $changes = [new FileChangeData('CLAUDE.md', FileChangeType::Update, 1, 1, [])];

        $this->dispatch(new RecordFileChangesCommand($run->id, RecordFileChangesData::new($changes)));

        Queue::assertPushed(CompareEachPublication::class);
    }
}
