<?php

declare(strict_types=1);

namespace App\Deprecated\Accounts;

use App\Engine\Docker\Contracts\DockerService as Docker;
use App\Engine\Docker\Dtos\ContainerStart;
use App\Engine\Docker\Dtos\Mount;
use App\Deprecated\Projects\Project\ProjectFolderService;
use App\Deprecated\Support\Files\Contracts\FileService;
use App\Deprecated\Support\Files\Dtos\Depth;
use App\Deprecated\Support\Files\Dtos\FilePath;
use App\Deprecated\Support\Files\Enums\Permission;
use App\Deprecated\Support\Files\Enums\RootFolder;
use Illuminate\Container\Attributes\Config;
use Illuminate\Support\Str;

/**
 * The user the agents' drivers are on the accounts volume. Inside their containers they run as 10001, but a rootless
 * Docker shifts every user by its own offset (10001 is 110000 on one such machine), so a login folder handed to 10001
 * would belong to someone else. A short probe container of the agent daemon finds the real user once, and it is kept.
 *
 * @deprecated
 */
final readonly class AgentUserService
{
    /**
     * Where the user found is kept, so the probe runs once for the volume.
     */
    private const string RECORD = 'agent-user';

    private const string PROBE_FOLDER = 'agent-user-probe';

    /**
     * The most seconds the probe may take; it only writes one empty file.
     */
    private const int PROBE_SECOND_LIMIT = 60;

    public function __construct(
        private Docker $docker,
        private FileService $files,
        private ProjectFolderService $folders,
        #[Config('journal.accounts.root')]
        private string $accounts,
        #[Config('journal.accounts.agent_user')]
        private int|string|null $configured = null,
    ) {}

    /**
     * The agents' user on the accounts volume: the one the installation names, kept from an earlier probe, or found
     * now.
     */
    public function onVolume(): int
    {
        if ($this->hasConfiguredUserId()) {
            return (int) $this->configured;
        }

        $record = FilePath::in(RootFolder::Accounts, self::RECORD);
        $kept = $this->files->readWhenPresent($record)->filter(ctype_digit(...));

        if ($kept->isDefined()) {
            return (int) $kept->get();
        }

        $found = $this->probe();
        $this->files->write($record, (string) $found, Permission::Shared);

        return $found;
    }

    /**
     * Has the folder manager, running as the agents' user, write one empty file into a folder anyone may write, and
     * reads who owns it on the volume.
     */
    private function probe(): int
    {
        $name = Str::lower(Str::random(12));
        $folder = FilePath::in(RootFolder::Accounts, self::PROBE_FOLDER."/{$name}");
        $this->files->makeFolder($folder, Permission::Open);
        $this->folders->buildProjectImage();

        $source = "{$this->accounts}/{$folder->relative}";

        $container = $this->docker->startContainer(new ContainerStart(
            ProjectFolderService::PROJECT_IMAGE,
            "journal-agent-user-{$name}",
            ['-r', 'touch("/probe/owner");'],
            mounts: [new Mount($source, '/probe', false)],
        ));

        $this->docker->waitForExit($container->id, self::PROBE_SECOND_LIMIT);
        $this->docker->removeContainer($container->id);

        $owner = $this->files->stat($folder->child('owner'))->ownerId;
        $this->files->deleteFolder($folder, Depth::levels(1));

        return $owner;
    }

    private function hasConfiguredUserId(): bool
    {
        return is_numeric($this->configured);
    }
}
