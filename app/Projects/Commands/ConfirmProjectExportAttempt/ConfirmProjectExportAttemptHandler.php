<?php

declare(strict_types=1);

namespace App\Projects\Commands\ConfirmProjectExportAttempt;

use App\Bus\Attributes\Atomic;
use App\Bus\Concerns\InteractsWithBus;
use App\Bus\Contracts\CommandHandler;
use App\Projects\Commands\CreateProject\CreateProjectCommand;
use App\Projects\Commands\RequestProjectExport\RequestProjectExportCommand;
use App\Projects\Data\ConfirmedProjectExport;
use App\Projects\Exceptions\ProjectFolderRefused;
use App\Projects\Models\HostMachineFolder;
use App\Projects\Models\Project;
use App\Projects\Models\ProjectExportAttempt;
use App\Projects\Project\ProjectExportCatalogue;
use App\Resolvers\Projects\ProjectExportAttemptResolver;
use App\Resolvers\Projects\ProjectResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use Generator;
use PhpOption\Option;

#[Atomic]

/**
 * Confirms the folder an export attempt reported, so the updater can check and bind it.
 */
final readonly class ConfirmProjectExportAttemptHandler implements CommandHandler
{
    use InteractsWithBus;

    /**
     * @param  ProjectExportAttemptResolver<ProjectExportAttempt>  $attempt
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock, Load('linkedFolder')]
        private ProjectExportAttemptResolver $attempt,

        // ----------[ Dependencies ]----------

        private ProjectExportCatalogue $exports,

    ) {}

    /**
     * @return Generator<int, CreateProjectCommand|RequestProjectExportCommand, mixed, ConfirmedProjectExport>
     *
     * @throws ProjectFolderRefused when the request ended or reported nothing
     */
    public function handle(ConfirmProjectExportAttemptCommand $command): Generator
    {
        $attempt = $this->attempt->resolve();

        if ($attempt->isFromHostMachine()) {
            $linked = $this->linkedProjectId($attempt);

            if ($linked->isDefined()) {
                return ConfirmedProjectExport::linked($linked->get());
            }

            $key = "host-machine-folder:{$attempt->id}";
            $folderName = basename((string) $attempt->reported_path);

            $created = yield from $this->childResult(new CreateProjectCommand($key, $folderName));

            $project = ProjectResolver::one($created->id)->resolve();

            $attempt->createHostMachineFolder($project);

            return ConfirmedProjectExport::linked($created->id);
        }

        $path = (string) $attempt->reported_path;
        $exportId = $this->exports->freeIdFor($path);

        yield new RequestProjectExportCommand($exportId, $path);

        $attempt->confirm($exportId);

        return ConfirmedProjectExport::requested($exportId);
    }

    /**
     * Confirms the link a folder on another machine reported, and the project it already became: a folder linked
     * before keeps its project, when it is the same folder of the same actor.
     *
     * @return Option<string>
     *
     * @throws ProjectFolderRefused when the request ended, reported nothing, or the folder is another one
     */
    private function linkedProjectId(ProjectExportAttempt $attempt): Option
    {
        $attempt->confirmLink();

        $found = Option::fromValue($attempt->linkedFolder);

        if ($found->isDefined()) {
            $this->assertMatchesLink($attempt, $found->get());
        }

        return $found->map(static fn (HostMachineFolder $folder) => $folder->project_id);
    }

    private function assertMatchesLink(ProjectExportAttempt $attempt, HostMachineFolder $folder): void
    {
        if ($this->hasMismatchedExportFolder($folder, $attempt)) {
            throw ProjectFolderRefused::keyBelongsToAnotherFolder();
        }
    }

    private function hasMismatchedExportFolder(
        HostMachineFolder $folder,
        ProjectExportAttempt $attempt,
    ): bool {
        return ! $folder->owningActor()->isSameAs($attempt->actor()) || $folder->path !== $attempt->reported_path;
    }
}
