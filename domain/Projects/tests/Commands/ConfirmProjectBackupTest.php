<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Commands;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Commands\ConfirmProjectBackup\ConfirmProjectBackupCommand;
use Domain\Projects\Commands\CreateProjectBackup\CreateProjectBackupCommand;
use Domain\Projects\Data\ConfirmProjectBackupData;
use Domain\Projects\Enums\BackupDisk;
use Domain\Projects\Jobs\BackUpProjectStorage;
use Domain\Projects\Tests\Support\SeedsStorage;
use Illuminate\Support\Facades\Bus;

#[Tests(ConfirmProjectBackupCommand::class)]
final class ConfirmProjectBackupTest extends EngineTestCase
{
    use SeedsStorage;

    public function test_the_written_backup_keeps_where_it_lies_its_digest_and_its_disk(): void
    {
        $this->actor();

        $project = $this->readyProject();

        Bus::fake([BackUpProjectStorage::class]);

        $backup = $this->dispatch(new CreateProjectBackupCommand($project->id));

        $data = ConfirmProjectBackupData::from([
            'location' => "{$backup->id}.tar.age",
            'digest' => str_repeat('c', 64),
            'keyReference' => 'sealed-key',
            'disk' => BackupDisk::Other,
        ]);

        $confirmed = $this->dispatch(new ConfirmProjectBackupCommand($project->id, $backup->id, $data));

        $this->assertSame("{$backup->id}.tar.age", $confirmed->location->get());
        $this->assertSame(BackupDisk::Other, $confirmed->disk);
    }
}
