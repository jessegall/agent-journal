<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Domains\RunningWorkReader;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Commands\CreateProjectBackup\CreateProjectBackupCommand;
use Domain\Projects\Jobs\BackUpProjectStorage;
use Domain\Projects\Tests\Support\SeedsStorage;
use Illuminate\Support\Facades\Bus;

#[EngineTest(RunningWorkReader::class)]
final class RunningWorkReaderTest extends EngineTestCase
{
    use SeedsStorage;

    public function test_nothing_runs_in_a_quiet_journal(): void
    {
        $this->assertSame([], $this->app->make(RunningWorkReader::class)->lines());
    }

    public function test_an_agent_in_a_turn_and_the_storage_work_of_a_domain_are_named(): void
    {
        $actor = $this->actor();
        $project = $this->readyProject();

        Bus::fake([BackUpProjectStorage::class]);

        $this->dispatch(new CreateProjectBackupCommand($project->id));

        $this->workInRun($actor, 'chat:1');

        $lines = $this->app->make(RunningWorkReader::class)->lines();

        $this->assertCount(2, $lines);

        $this->assertContains(__('projects.running_storage_work.line', [
            'type' => 'backup',
            'number' => $project->number,
        ]), $lines);
    }
}
