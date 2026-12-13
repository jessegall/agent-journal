<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Commands;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Commands\CreateProjectBackup\CreateProjectBackupCommand;
use Domain\Projects\Commands\UpdateProjectBackup\UpdateProjectBackupCommand;
use Domain\Projects\Data\UpdateProjectBackupData;
use Domain\Projects\Jobs\BackUpProjectStorage;
use Domain\Projects\Tests\Support\SeedsStorage;
use Illuminate\Support\Facades\Bus;

#[Tests(UpdateProjectBackupCommand::class)]
final class UpdateProjectBackupTest extends EngineTestCase
{
    use SeedsStorage;

    public function test_a_restore_that_came_back_equal_shows_tested(): void
    {
        $this->actor();

        $project = $this->readyProject();

        Bus::fake([BackUpProjectStorage::class]);

        $backup = $this->dispatch(new CreateProjectBackupCommand($project->id));
        $data = UpdateProjectBackupData::from(['isRestoreTested' => true]);

        $updated = $this->dispatch(new UpdateProjectBackupCommand($project->id, $backup->id, $data));

        $this->assertTrue($updated->isRestoreTested);
        $this->assertTrue($updated->restoreFault->isEmpty());
    }

    public function test_a_restore_that_failed_keeps_why(): void
    {
        $this->actor();

        $project = $this->readyProject();

        Bus::fake([BackUpProjectStorage::class]);

        $backup = $this->dispatch(new CreateProjectBackupCommand($project->id));
        $fault = __('projects.project_backup_report.restore_damaged');
        $data = UpdateProjectBackupData::from(['isRestoreTested' => false, 'restoreFault' => $fault]);

        $updated = $this->dispatch(new UpdateProjectBackupCommand($project->id, $backup->id, $data));

        $this->assertFalse($updated->isRestoreTested);
        $this->assertSame($fault, $updated->restoreFault->get());
    }
}
