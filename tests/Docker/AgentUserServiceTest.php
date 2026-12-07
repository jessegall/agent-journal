<?php

declare(strict_types=1);

namespace Tests\Docker;

use App\Accounts\AgentUserService;
use App\Accounts\Commands\StartSignIn\StartSignInCommand;
use App\Accounts\Enums\SignInMethod;
use App\Accounts\Jobs\WatchSignIn;
use App\Bus\Routines\RoutineRunner;
use App\Docker\Contracts\DockerApi;
use App\Docker\Dtos\ContainerStart;
use App\Docker\Dtos\Mount;
use App\Drivers\DriverKey;
use App\Projects\Project\ProjectFolderService;
use App\Resolvers\Accounts\SignInAttemptResolver;
use App\Support\Files\Contracts\FileService;
use App\Support\Files\Dtos\FilePath;
use App\Support\Files\Enums\Permission;
use App\Support\Files\Enums\RootFolder;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\CommitsHookRecords;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * The agents' user is found on the accounts volume as the agent daemon maps it, so a private folder handed to that
 * user is one the agents can write, whatever offset a rootless Docker shifts users by.
 */
#[TimeLimit(seconds: 300, reason: 'The probe builds the folder manager image the first time.')]
final class AgentUserServiceTest extends DockerTestCase
{
    use CommitsHookRecords;

    protected const array TABLES = [
        'sign_in_attempts',
        'workflows',
        'workflow_history',
        'routine_updates',
        'routine_attempts',
        'routine_command_receipts',
    ];

    #[Test]
    public function a_private_folder_handed_to_the_user_found_is_writable_by_the_agents(): void
    {
        Queue::fake();
        config([
            'routines.enabled' => true,
            'journal.accounts.agent_user' => null,
            'journal.docker.installation_id' => '1c26762a-ca48-4225-a551-382bbe8918c8',
            'journal.docker.daemon_id' => $this->app->make(DockerApi::class)->daemonId(),
        ]);
        $files = $this->app->make(FileService::class);
        $record = FilePath::in(RootFolder::Accounts, 'agent-user');

        if ($files->exists($record)) {
            $files->delete($record);
        }

        $start = new StartSignInCommand(DriverKey::fromString('claude'), SignInMethod::ProviderToken);
        $id = $this->journal->owner()->asOwner($start)->get()->id;
        $attempt = SignInAttemptResolver::one($id)->resolve();
        $run = $attempt->uid_probe_run_id;
        $this->assertNotNull($run);
        $runner = $this->app->make(RoutineRunner::class);
        $watch = new WatchSignIn($id);

        for ($look = 0; $look < 20 && $attempt->refresh()->volume_uid === null; $look++) {
            $runner->resume($run);
            $this->app->call([$watch, 'handle']);
            usleep(100_000);
        }

        $user = $this->app->make(AgentUserService::class)->cachedOwner()->get();
        $folder = FilePath::in(RootFolder::Accounts, 'agent-user-test-'.Str::lower(Str::random(8)));
        $files->makeFolder($folder, Permission::OwnerOnly);
        $files->changeOwner($folder, $user);

        $source = (string) config('journal.accounts.root')."/{$folder->relative}";
        $container = $this->startContainer(new ContainerStart(
            ProjectFolderService::PROJECT_IMAGE,
            'journal-docker-test-'.Str::lower(Str::random(8)),
            ['-r', 'file_put_contents("/login/token", "secret");'],
            mounts: [new Mount($source, '/login', false)],
        ));
        $this->started($container);
        $this->exitCodeOf($container);

        $this->assertTrue($files->exists($folder->child('token')));
        $this->assertSame((string) $user, trim($files->read($record)));
    }
}
