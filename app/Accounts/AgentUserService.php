<?php

declare(strict_types=1);

namespace App\Accounts;

use App\Docker\ContainerStarter;
use App\Docker\Contracts\DockerApi;
use App\Docker\Dtos\Container;
use App\Docker\Dtos\ContainerStart;
use App\Docker\Dtos\Mount;
use App\Projects\Project\ProjectFolderService;
use App\Support\Files\Contracts\FileService;
use App\Support\Files\Dtos\Depth;
use App\Support\Files\Dtos\FilePath;
use App\Support\Files\Enums\Permission;
use App\Support\Files\Enums\RootFolder;
use Illuminate\Container\Attributes\Config;
use Illuminate\Support\Str;
use PhpOption\Option;
use PhpOption\Some;

/**
 * The user the agents' drivers are on the accounts volume. Inside their containers they run as 10001, but a rootless
 * Docker shifts every user by its own offset (10001 is 110000 on one such machine), so a login folder handed to 10001
 * would belong to someone else. A short probe container of the agent daemon finds the real user once, and it is kept.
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
        private DockerApi $docker,
        private ContainerStarter $containers,
        private FileService $files,
        private ProjectFolderService $folders,
        #[Config('journal.accounts.root')]
        private string $accounts,
        #[Config('journal.accounts.agent_user')]
        private int|string|null $configured,
    ) {}

    /**
     * The agents' user on the accounts volume: the one the installation names, kept from an earlier probe, or found
     * now.
     */
    public function onVolume(): int
    {
        return $this->cachedOwner()->getOrCall($this->probeAndRemember(...));
    }

    /**
     * @return Option<int>
     */
    public function cachedOwner(): Option
    {
        if (is_numeric($this->configured)) {
            return Some::create((int) $this->configured);
        }

        $record = FilePath::in(RootFolder::Accounts, self::RECORD);

        return $this->files->readWhenPresent($record)->filter(ctype_digit(...))->map(intval(...));
    }

    public function remember(int $ownerId): void
    {
        $record = FilePath::in(RootFolder::Accounts, self::RECORD);
        $this->files->write($record, (string) $ownerId, Permission::Shared);
    }

    private function probeAndRemember(): int
    {
        $found = $this->probe();
        $this->remember($found);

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

        $start = new ContainerStart(
            ProjectFolderService::PROJECT_IMAGE,
            "journal-agent-user-{$name}",
            ['-r', 'touch("/probe/owner");'],
            mounts: [new Mount($source, '/probe', false)],
        );

        $this->containers->runTemporary($start, $this->waitForProbe(...));

        $owner = $this->files->stat($folder->child('owner'))->ownerId;
        $this->files->deleteFolder($folder, Depth::levels(1));

        return $owner;
    }

    private function waitForProbe(Container $container): int
    {
        return $this->docker->waitForContainer($container->id, self::PROBE_SECOND_LIMIT);
    }
}
