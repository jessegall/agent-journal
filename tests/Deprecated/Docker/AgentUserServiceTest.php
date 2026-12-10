<?php

declare(strict_types=1);

namespace Tests\Deprecated\Docker;

use App\Deprecated\Accounts\AgentUserService;
use App\Engine\Docker\Dtos\ContainerStart;
use App\Engine\Docker\Dtos\Mount;
use App\Deprecated\Projects\Project\ProjectFolderService;
use App\Deprecated\Support\Files\Contracts\FileService;
use App\Deprecated\Support\Files\Dtos\FilePath;
use App\Deprecated\Support\Files\Enums\Permission;
use App\Deprecated\Support\Files\Enums\RootFolder;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Tests\Deprecated\Support\TimeLimits\TimeLimit;
use Tests\Deprecated\Docker\DockerTestCase;

/**
 * The agents' user is found on the accounts volume as the agent daemon maps it, so a private folder handed to that
 * user is one the agents can write, whatever offset a rootless Docker shifts users by.
 */
#[TimeLimit(seconds: 300, reason: 'The probe builds the folder manager image the first time.')]
final class AgentUserServiceTest extends DockerTestCase
{
    #[Test]
    public function a_private_folder_handed_to_the_user_found_is_writable_by_the_agents(): void
    {
        config()->set('journal.accounts.agent_user');
        $files = $this->app->make(FileService::class);
        $record = FilePath::in(RootFolder::Accounts, 'agent-user');

        if ($files->exists($record)) {
            $files->delete($record);
        }

        $user = $this->app->make(AgentUserService::class)->onVolume();
        $folder = FilePath::in(RootFolder::Accounts, 'agent-user-test-'.Str::lower(Str::random(8)));
        $files->makeFolder($folder, Permission::OwnerOnly);
        $files->changeOwner($folder, $user);

        $source = (string) config('journal.accounts.root')."/{$folder->relative}";
        $container = $this->docker()->startContainer(new ContainerStart(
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
