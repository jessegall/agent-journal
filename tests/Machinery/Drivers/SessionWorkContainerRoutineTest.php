<?php

declare(strict_types=1);

namespace Tests\Machinery\Drivers;

use App\Agents\Commands\StopAgent\StopAgentCommand;
use App\Agents\Models\AgentSession;
use App\Bus\Enums\CommandEntry;
use App\Bus\Routines\Enums\RoutineStatus;
use App\Bus\Routines\Jobs\ResumeRoutine;
use App\Bus\Routines\RoutineRunner;
use App\Drivers\Routines\Data\SessionInput;
use App\Drivers\Routines\SessionWorkContainerRoutine;
use App\Drivers\Routines\SessionWorkHost;
use App\Sessions\Commands\EndAgentSession\EndAgentSessionCommand;
use App\Support\Files\Enums\RootFolder;
use Illuminate\Support\Facades\Queue;
use Tests\Support\CommitsHookRecords;
use Tests\Support\Docker\AgentContainerRecording;
use Tests\Support\Docker\ContainerInventoryRecording;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\Files\UsesTemporaryRootFolders;
use Tests\TestCase;

#[TestsMachinery(SessionWorkContainerRoutine::class)]
final class SessionWorkContainerRoutineTest extends TestCase
{
    use CommitsHookRecords;
    use UsesTemporaryRootFolders;

    protected const array TABLES = [
        'workflows',
        'workflow_history',
        'routine_updates',
        'routine_attempts',
        'routine_command_receipts',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->useTemporaryFolderFor(RootFolder::Temporary);
    }

    public function test_two_supervisors_replace_one_stopped_host_and_receive_the_same_generation(): void
    {
        config([
            'routines.enabled' => true,
            'journal.docker.installation_id' => AgentContainerRecording::INSTALLATION,
            'journal.docker.daemon_id' => AgentContainerRecording::DAEMON,
        ]);

        Queue::fake();
        $old = new AgentContainerRecording(containerId: 'original-work-container');
        $new = new AgentContainerRecording(containerId: 'replacement-work-container');
        new ContainerInventoryRecording([$old, $new])->install();

        $session = $this->journal->owner()->agent('Writer')->sessionOf('Writer');
        $input = SessionInput::from(['sessionId' => $session->id]);
        $first = $this->app->make(SessionWorkHost::class);
        $second = $this->app->make(SessionWorkHost::class);

        $this->assertNull($first->request($input));
        $this->assertNull($second->request($input));
        Queue::assertPushed(ResumeRoutine::class, 1);
        $queued = Queue::pushed(ResumeRoutine::class)->first();
        $this->assertInstanceOf(ResumeRoutine::class, $queued);
        $runner = $this->app->make(RoutineRunner::class);
        $runner->resume($queued->runId);

        $this->assertSame($old->containerId, $first->request($input));
        $this->assertSame(1, $session->refresh()->work_container_generation);
        $old->exit();

        $this->assertNull($first->request($input));
        $this->assertNull($second->request($input));
        $this->assertDatabaseCount('routine_updates', 1);
        $runner->resume($queued->runId);

        $this->assertSame($new->containerId, $first->request($input));
        $this->assertSame($new->containerId, $second->request($input));
        $this->assertSame(2, $session->refresh()->work_container_generation);
        $this->assertSame(1, $old->removals);
        $this->assertSame(1, $new->creates);
        $this->assertSame(1, $new->starts);

        $this->end($session);
        $runner->resume($queued->runId);

        $this->assertSame(1, $new->stops);
        $this->assertSame(1, $new->removals);
        $this->assertDatabaseHas('workflows', ['id' => $queued->runId, 'status' => RoutineStatus::Completed->value]);
    }

    private function end(AgentSession $session): void
    {
        $this->journal->asOwner(new StopAgentCommand($session->agent_id));
        $this->journal->withSessionDriverLock($session, function () use ($session): void {
            $this->journal->runAtTrustedEntry(
                CommandEntry::DriverWorker,
                'finish session stop',
                new EndAgentSessionCommand($session->id),
            );
        });
    }
}
