<?php

declare(strict_types=1);

namespace Domain\Projects\Installers;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Installers\Contracts\GivenFolderInstaller;
use App\Engine\Installers\Dto\InstallerCode;
use App\Engine\Options\Option;
use Domain\Projects\Commands\CreateProjectLink\CreateProjectLinkCommand;
use Domain\Projects\Models\Project;
use Override;

/**
 * Gives the script that links a given folder to the project that asked for it, with a new one-time code.
 */
final readonly class GivenProjectFolderInstaller implements GivenFolderInstaller
{
    public function __construct(
        private CommandBus $commands,
        private ProjectFolderInstaller $installer,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function scriptForGrant(string $grantId): Option
    {
        return Project::query()
            ->withStorage($grantId)
            ->option()
            ->filterNot(static fn (Project $project): bool => self::isFolderLinked($project, $grantId))
            ->flatMap($this->scriptWithNewCode(...));
    }

    /**
     * The link script of the project, with a code made for this one run.
     *
     * @param  Project  $project
     * @return Option<string>
     */
    private function scriptWithNewCode(Project $project): Option
    {
        $this->commands->dispatch(new CreateProjectLinkCommand($project->id));

        return Project::findById($project->id)
            ->flatMap(static fn (Project $waiting): Option => $waiting->linkCode())
            ->flatMap(fn (string $code): Option => $this->installer->scriptFor(new InstallerCode($code)));
    }

    /**
     * Whether the project, or another one, is linked to the folder of the storage already.
     */
    private static function isFolderLinked(Project $project, string $storageId): bool
    {
        $storage = $project->getStorages([$storageId])->firstOrFail();

        return $project->isLinked() || Project::query()->linkedAt($storage->location)->exists();
    }
}
