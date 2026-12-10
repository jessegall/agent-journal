<?php

declare(strict_types=1);

namespace App\Deprecated\Projects\Commands\ConfirmProjectExportAttempt;

use App\Deprecated\Bus\Attributes\Atomic;
use App\Deprecated\Bus\Concerns\InteractsWithBus;
use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Projects\Commands\CreateProject\CreateProjectCommand;
use App\Deprecated\Projects\Commands\RequestProjectExport\RequestProjectExportCommand;
use App\Deprecated\Projects\Data\ConfirmedProjectExport;
use App\Deprecated\Projects\Exceptions\ProjectFolderRefused;
use App\Deprecated\Projects\Models\HostMachineFolder;
use App\Deprecated\Projects\Models\ProjectExportAttempt;
use App\Deprecated\Projects\Project\ProjectExportCatalogue;
use App\Deprecated\Resolvers\Projects\ProjectExportAttemptResolver;
use App\Deprecated\Resolvers\Projects\ProjectResolver;
use App\Deprecated\Support\Resolver\Attributes\Load;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use Generator;
use PhpOption\Option;
use App\Deprecated\Projects\Commands\ConfirmProjectExportAttempt\ConfirmProjectExportAttemptCommand;

/**
 * @deprecated
 */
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

        #[Lock, Load('linkedFolder')]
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
        $attempt = $this->attempt->byId($command->attemptId)->resolve();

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
