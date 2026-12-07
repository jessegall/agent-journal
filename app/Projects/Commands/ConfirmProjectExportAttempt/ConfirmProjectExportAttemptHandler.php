<?php

declare(strict_types=1);

namespace App\Projects\Commands\ConfirmProjectExportAttempt;

use App\Bus\Attributes\Atomic;
use App\Bus\Contracts\CommandHandler;
use App\Projects\Commands\RequestProjectExport\RequestProjectExportCommand;
use App\Projects\Data\ConfirmedProjectExport;
use App\Projects\Exceptions\ProjectFolderRefused;
use App\Projects\Models\HostMachineFolder;
use App\Projects\Models\Project;
use App\Projects\Models\ProjectExportAttempt;
use App\Projects\Project\ProjectExportCatalogue;
use App\Resolvers\Projects\ProjectExportAttemptResolver;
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
     * @return Generator<int, RequestProjectExportCommand, mixed, ConfirmedProjectExport>
     *
     * @throws ProjectFolderRefused when the request ended or reported nothing
     */
    public function handle(ConfirmProjectExportAttemptCommand $command): Generator
    {
        $attempt = $this->attempt->resolve();

        if ($attempt->isFromHostMachine()) {
            return $this->confirmedLink($attempt);
        }

        $path = (string) $attempt->reported_path;
        $exportId = $this->exports->freeIdFor($path);

        yield new RequestProjectExportCommand($exportId, $path);

        $attempt->confirm($exportId);

        return ConfirmedProjectExport::requested($exportId);
    }

    private function confirmedLink(ProjectExportAttempt $attempt): ConfirmedProjectExport
    {
        $project = $this->linkFromHostMachine($attempt);
        $resource = $project->asResource();

        return ConfirmedProjectExport::linked($resource->id);
    }

    /**
     * A folder on another machine becomes a project of its own, linked to that machine and path; nothing is added to
     * the journal's machine.
     *
     * @throws ProjectFolderRefused when nothing was reported, or the request ended
     */
    private function linkFromHostMachine(ProjectExportAttempt $attempt): Project
    {
        $attempt->confirmLink();
        $path = (string) $attempt->reported_path;

        $found = Option::fromValue($attempt->linkedFolder);

        if ($found->isDefined()) {
            $folder = $found->get();
            $this->assertMatchesLink($attempt, $folder);

            return $folder->project;
        }

        $project = Project::create("host-machine-folder:{$attempt->id}", basename($path));
        $attempt->createHostMachineFolder($project);

        return $project;
    }

    private function assertMatchesLink(ProjectExportAttempt $attempt, HostMachineFolder $folder): void
    {
        if ($this->hasMismatchedExportFolder($folder, $attempt)) {
            throw ProjectFolderRefused::keyBelongsToAnotherFolder();
        }
    }

    private function hasMismatchedExportFolder(
        \App\Projects\Models\HostMachineFolder $folder,
        \App\Projects\Models\ProjectExportAttempt $attempt,
    ): bool
    {
        return ! $folder->owningActor()->isSameAs($attempt->actor()) || $folder->path !== $attempt->reported_path;
    }
}
