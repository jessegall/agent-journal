<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Drivers\Data\FileChangeData;
use App\Engine\Drivers\Enums\FileChangeType;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\RecordFileChanges\RecordFileChangesCommand;
use App\Engine\Sessions\Data\RecordFileChangesData;
use App\Engine\Sessions\Models\DriverRun;
use Illuminate\Support\Facades\Schema;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject('app/Engine/Sessions/migrations/2027_02_14_121684_keep_one_file_edit_per_shell_call.php')]
final class DriverRunFileChangesMigrationTest extends EngineTestCase
{
    private const string MIGRATION = 'app/Engine/Sessions/migrations/2027_02_14_121684_keep_one_file_edit_per_shell_call.php';

    public function test_an_upgrade_keeps_earlier_edits_of_the_same_file(): void
    {
        $migration = require base_path(self::MIGRATION);
        $migration->down();

        $actor = $this->actor();
        $token = DriverRun::hashOf('run-key');
        $command = new CreateDriverRunCommand($actor->actorId(), 'inbox:chat', $token, StreamJsonDriver::class);
        $started = $this->dispatch($command);
        $run = DriverRun::query()->findOrFail($started->id);
        $change = new FileChangeData('notes.md', FileChangeType::Update, 1, 0, []);
        $data = RecordFileChangesData::new([$change]);

        $this->dispatch(new RecordFileChangesCommand($run->id, $data));
        $this->dispatch(new RecordFileChangesCommand($run->id, $data));
        $before = $run->fileChangesInOrderIds();

        $migration->up();

        $this->assertTrue(Schema::hasIndex('driver_run_file_changes', ['driver_run_id', 'call_path_key'], 'unique'));
        $this->assertCount(2, $before);
        $this->assertSame($before, $run->fileChangesInOrderIds());
    }
}
