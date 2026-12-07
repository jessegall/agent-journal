<?php

declare(strict_types=1);

namespace Tests\Machinery\Drivers;

use App\Accounts\Commands\CancelSignIn\CancelSignInCommand;
use App\Accounts\Commands\StartSignIn\StartSignInCommand;
use App\Accounts\Enums\SignInMethod;
use App\Accounts\Enums\SignInStatus;
use App\Accounts\Jobs\CleanSignIn;
use App\Accounts\Jobs\WatchSignIn;
use App\Accounts\Routines\SignInContainerPreparation;
use App\Accounts\Routines\SignInContainerRoutine;
use App\Bus\Routines\Enums\RoutineStatus;
use App\Bus\Routines\RoutineRunner;
use App\Docker\ContainerOwnership;
use App\Drivers\DriverKey;
use App\Resolvers\Accounts\SignInAttemptResolver;
use App\Support\Files\Enums\RootFolder;
use Illuminate\Support\Facades\Queue;
use Tests\Support\CommitsHookRecords;
use Tests\Support\Docker\AgentContainerRecording;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\Files\UsesTemporaryRootFolders;
use Tests\TestCase;

#[TestsMachinery(SignInContainerRoutine::class)]
final class SignInContainerRoutineTest extends TestCase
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

    public function test_a_created_login_is_adopted_once_and_cancellation_wins_over_a_late_exit(): void
    {
        $this->useTemporaryFolderFor(RootFolder::Accounts);
        config([
            'routines.enabled' => true,
            'journal.accounts.agent_user' => posix_geteuid(),
            'journal.docker.installation_id' => AgentContainerRecording::INSTALLATION,
            'journal.docker.daemon_id' => AgentContainerRecording::DAEMON,
        ]);

        Queue::fake();
        $recording = new AgentContainerRecording();
        $recording->install();

        $command = new StartSignInCommand(DriverKey::fromString('claude'), SignInMethod::OAuth);
        $attemptId = $this->journal->owner()->asOwner($command)->get()->id;
        $attempt = SignInAttemptResolver::one($attemptId)->resolve();
        $runId = $attempt->container_run_id;
        $this->assertNotNull($runId);

        $start = $this->app->make(SignInContainerPreparation::class)->describe($attempt);
        $recording->existing($this->app->make(ContainerOwnership::class)->mark($start));

        $runner = $this->app->make(RoutineRunner::class);
        $runner->resume($runId);
        $this->assertSame($recording->containerId, $attempt->refresh()->container_id);
        $this->assertDatabaseHas('workflows', ['id' => $runId, 'status' => RoutineStatus::Waiting->value]);

        $watch = Queue::pushed(WatchSignIn::class)->first();
        $this->assertInstanceOf(WatchSignIn::class, $watch);
        $this->app->call([$watch, 'handle']);
        $runner->resume($runId);
        $this->assertDatabaseMissing('routine_updates', ['run_id' => $runId]);
        $this->assertSame(1, $recording->starts);
        $this->assertSame(0, $recording->creates);

        $this->journal->asOwner(new CancelSignInCommand($attemptId));
        $recording->exitCleanly();
        $this->app->call([$watch, 'handle']);
        $clean = Queue::pushed(CleanSignIn::class)->first();
        $this->assertInstanceOf(CleanSignIn::class, $clean);
        $this->app->call([$clean, 'handle']);
        $runner->resume($runId);
        $this->app->call([$clean, 'handle']);

        $this->assertSame(SignInStatus::Cancelled, $attempt->refresh()->status);
        $this->assertNull($attempt->result_account_id);
        $this->assertNotNull($attempt->cleaned_at);
        $this->assertSame(1, $recording->removals);
        $this->assertDatabaseHas('workflows', ['id' => $runId, 'status' => RoutineStatus::Completed->value]);
    }
}
