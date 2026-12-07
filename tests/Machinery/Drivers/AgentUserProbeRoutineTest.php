<?php

declare(strict_types=1);

namespace Tests\Machinery\Drivers;

use App\Accounts\AgentUserService;
use App\Accounts\Commands\StartSignIn\StartSignInCommand;
use App\Accounts\Commands\SubmitSignInCode\SubmitSignInCodeCommand;
use App\Accounts\Enums\SignInMethod;
use App\Accounts\Enums\SignInStatus;
use App\Accounts\Exceptions\SignInRefused;
use App\Accounts\Jobs\WatchSignIn;
use App\Accounts\Models\SignInAttempt;
use App\Accounts\Routines\AgentUserProbeRoutine;
use App\Accounts\Routines\Data\ProbeInput;
use App\Accounts\Routines\ProbeFolder;
use App\Bus\Routines\Enums\RoutineStatus;
use App\Bus\Routines\Jobs\ResumeRoutine;
use App\Bus\Routines\RoutineRunner;
use App\Drivers\DriverKey;
use App\Resolvers\Accounts\SignInAttemptResolver;
use App\Support\Files\Contracts\FileService;
use App\Support\Files\Enums\Permission;
use App\Support\Files\Enums\RootFolder;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Queue;
use Tests\Fixtures\Bus\Routines\SlotInterrupted;
use Tests\Support\CommitsHookRecords;
use Tests\Support\Docker\AgentContainerRecording;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\Files\UsesTemporaryRootFolders;
use Tests\TestCase;

#[TestsMachinery(AgentUserProbeRoutine::class)]
final class AgentUserProbeRoutineTest extends TestCase
{
    use CommitsHookRecords;
    use UsesTemporaryRootFolders;

    protected const array TABLES = [
        'sign_in_attempts',
        'workflows',
        'workflow_history',
        'routine_updates',
        'routine_attempts',
        'routine_command_receipts',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->useTemporaryFolderFor(RootFolder::Accounts);
        config([
            'routines.enabled' => true,
            'journal.accounts.agent_user' => null,
            'journal.docker.installation_id' => AgentContainerRecording::INSTALLATION,
            'journal.docker.daemon_id' => AgentContainerRecording::DAEMON,
        ]);

        Queue::fake();
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();

        parent::tearDown();
    }

    public function test_a_slow_image_and_a_lost_start_reply_keep_the_deadline_and_the_cold_login_accepts_only_after_uid(): void
    {
        $now = CarbonImmutable::now()->startOfSecond();
        CarbonImmutable::setTestNow($now);
        $attempt = $this->begin();
        $recording = $this->interruptedProbe($now);
        $resume = $this->resumeJob();
        $watch = $this->watchJob($attempt);
        $reply = new SubmitSignInCodeCommand($attempt->id, 'fixture-setup-token');

        $this->assertSame(SignInStatus::Starting, $attempt->status);
        $this->assertThrows(fn () => $this->journal->asOwner($reply), SignInRefused::class);
        $this->assertThrows(fn () => $this->resume($resume), SlotInterrupted::class);
        $this->assertSame(1, $recording->starts);

        CarbonImmutable::setTestNow($now->addSeconds(100));
        $this->resume($resume);
        $this->assertSame(1, $recording->starts);
        $owner = $this->writeProbeOwner($attempt);
        $recording->exitCleanly();
        $this->app->call([$watch, 'handle']);
        $this->assertSame(SignInStatus::Starting, $attempt->refresh()->status);

        CarbonImmutable::setTestNow($now->addSeconds(150));
        $this->resume($resume);
        $this->app->call([$watch, 'handle']);

        $this->assertSame(SignInStatus::Waiting, $attempt->refresh()->status);
        $this->assertSame($owner, $attempt->volume_uid);
        $this->assertSame(1, $recording->removals);
        $this->journal->asOwner($reply);
        $this->assertSame(SignInStatus::Complete, $attempt->refresh()->status);
        $this->assertDatabaseHas('workflows', ['id' => $resume->runId, 'status' => RoutineStatus::Completed->value]);
    }

    public function test_first_recovery_at_the_original_deadline_cleans_the_probe_without_publishing_an_owner(): void
    {
        $now = CarbonImmutable::now()->startOfSecond();
        CarbonImmutable::setTestNow($now);
        $attempt = $this->begin();
        $recording = $this->interruptedProbe($now);
        $resume = $this->resumeJob();
        $this->assertThrows(fn () => $this->resume($resume), SlotInterrupted::class);

        CarbonImmutable::setTestNow($now->addSeconds(135));
        $this->resume($resume);
        $this->app->call([$this->watchJob($attempt), 'handle']);

        $this->assertSame(SignInStatus::Failed, $attempt->refresh()->status);
        $this->assertNull($attempt->volume_uid);
        $this->assertSame(1, $recording->starts);
        $this->assertSame(1, $recording->removals);
        $this->assertTrue($this->app->make(AgentUserService::class)->cachedOwner()->isEmpty());
    }

    private function interruptedProbe(CarbonImmutable $now): AgentContainerRecording
    {
        $canInterrupt = true;
        $recording = null;
        $recording = new AgentContainerRecording(
            beforeInspection: function () use (&$recording, &$canInterrupt): void {
                if ($canInterrupt && $recording->starts > 0) {
                    $canInterrupt = false;

                    throw new SlotInterrupted();
                }
            },
            beforeBuild: fn () => CarbonImmutable::setTestNow($now->addSeconds(75)),
        );
        $recording->install();

        return $recording;
    }

    private function writeProbeOwner(SignInAttempt $attempt): int
    {
        $probe = ProbeInput::from(['attemptId' => $attempt->id]);
        $file = ProbeFolder::for($probe)->child('owner');
        $files = $this->app->make(FileService::class);
        $files->write($file, '', Permission::Shared);

        return $files->stat($file)->ownerId;
    }

    private function begin(): SignInAttempt
    {
        $command = new StartSignInCommand(DriverKey::fromString('claude'), SignInMethod::ProviderToken);
        $attempt = $this->journal->owner()->asOwner($command)->get()->id;

        return SignInAttemptResolver::one($attempt)->resolve();
    }

    private function resumeJob(): ResumeRoutine
    {
        $job = Queue::pushed(ResumeRoutine::class)->first();
        $this->assertInstanceOf(ResumeRoutine::class, $job);

        return $job;
    }

    private function watchJob(SignInAttempt $attempt): WatchSignIn
    {
        $job = Queue::pushed(WatchSignIn::class, static fn (WatchSignIn $watch) => $watch->attemptId === $attempt->id)->first();
        $this->assertInstanceOf(WatchSignIn::class, $job);

        return $job;
    }

    private function resume(ResumeRoutine $job): void
    {
        $this->app->make(RoutineRunner::class)->resume($job->runId);
    }
}
