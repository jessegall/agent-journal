<?php

declare(strict_types=1);

namespace Tests\Machinery\Drivers;

use App\Agents\Commands\QueueTurn\QueueTurnCommand;
use App\Agents\Commands\StartTurn\StartTurnCommand;
use App\Agents\TurnStartService;
use App\Bus\Routines\Jobs\ResumeRoutine;
use App\Bus\Routines\RoutineRunner;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Sessions\Data\TurnRequest;
use App\Sessions\Enums\SessionTurnStatus;
use App\Support\Files\Enums\RootFolder;
use Illuminate\Support\Facades\Queue;
use Tests\Support\CommitsHookRecords;
use Tests\Support\Docker\AgentContainerRecording;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\Files\UsesTemporaryRootFolders;
use Tests\TestCase;

#[TestsMachinery(TurnStartService::class)]
final class TurnStartServiceTest extends TestCase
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

        config([
            'routines.enabled' => true,
            'journal.docker.installation_id' => AgentContainerRecording::INSTALLATION,
            'journal.docker.daemon_id' => AgentContainerRecording::DAEMON,
        ]);

        $this->useTemporaryFolderFor(RootFolder::Temporary);
    }

    public function test_a_stopped_container_is_bound_and_claimed_before_one_start(): void
    {
        Queue::fake();
        $request = $this->reserve();
        $recording = new AgentContainerRecording(beforeStart: fn () => $this->assertClaimed($request));
        $recording->install();

        $this->start($request);
        $this->start($request);

        $turn = AgentSessionResolver::one($request->sessionId)->resolve()->turns()->findOrFail($request->id);
        $this->assertSame(SessionTurnStatus::Running, $turn->status);
        $this->assertSame(AgentContainerRecording::CONTAINER, $turn->container_id);
        $this->assertSame(1, $recording->creates);
        $this->assertSame(1, $recording->starts);
        $this->assertSame(0, $recording->removals);
    }

    public function test_a_mount_refusal_releases_only_the_created_container(): void
    {
        Queue::fake();
        $request = $this->reserve();
        $recording = new AgentContainerRecording(hasMountReport: false);
        $recording->install();

        $this->start($request);

        $turn = AgentSessionResolver::one($request->sessionId)->resolve()->turns()->findOrFail($request->id);
        $this->assertSame(SessionTurnStatus::Failed, $turn->status);
        $this->assertSame(1, $recording->creates);
        $this->assertSame(0, $recording->starts);
        $this->assertSame(1, $recording->removals);
    }

    private function reserve(): TurnRequest
    {
        $session = $this->journal->owner()->agent('Writer')->sessionOf('Writer');
        $request = TurnRequest::forSession($session, 'Continue.', []);
        $this->journal->asOwner(new QueueTurnCommand($request));
        $this->journal->asSystem(new StartTurnCommand($request));

        return $request;
    }

    private function start(TurnRequest $request): void
    {
        $service = $this->app->make(TurnStartService::class);
        $service->startReserved($request->id);
        $job = Queue::pushed(ResumeRoutine::class)->first();
        $this->assertInstanceOf(ResumeRoutine::class, $job);
        $this->app->make(RoutineRunner::class)->resume($job->runId);
    }

    private function assertClaimed(TurnRequest $request): void
    {
        $turn = AgentSessionResolver::one($request->sessionId)->resolve()->turns()->findOrFail($request->id);
        $this->assertSame(SessionTurnStatus::Reserved, $turn->status);
        $this->assertSame(AgentContainerRecording::CONTAINER, $turn->container_id);
        $this->assertNotNull($turn->start_claimed_at);
    }
}
