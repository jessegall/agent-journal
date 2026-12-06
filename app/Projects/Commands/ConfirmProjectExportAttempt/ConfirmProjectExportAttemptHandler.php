<?php

declare(strict_types=1);

namespace App\Projects\Commands\ConfirmProjectExportAttempt;

use App\Bus\Attributes\AtomicChildren;
use App\Bus\Contracts\CommandHandler;
use App\Projects\Commands\RequestProjectExport\RequestProjectExportCommand;
use App\Projects\Exceptions\ProjectFolderRefused;
use App\Projects\Models\HostMachineFolder;
use App\Projects\Models\Project;
use App\Projects\Models\ProjectExportAttempt;
use App\Projects\Project\ProjectExportCatalogue;
use App\Resolvers\Projects\HostMachineFolderResolver;
use App\Resolvers\Projects\ProjectExportAttemptResolver;
use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\Resolver;
use App\Support\Resolver\Attributes\ResolvesAs;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\Scopes\EntryValue;
use App\Support\Resolver\Scopes\IdScope;
use Generator;
use PhpOption\Option;

// ----------[ Resolver Scopes ]----------

#[Scoped(ProjectExportAttempt::class, [
    new IdScope(new EntryValue('command.attemptId')),
])]

// ----------[ Attributes ]----------

#[AtomicChildren('The folder is asked for in the transaction that confirms its request.')]
final readonly class ConfirmProjectExportAttemptHandler implements CommandHandler
{
    /**
     * @param  ProjectExportAttemptResolver<Option<ProjectExportAttempt>>  $attempt
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[ResolvesAs(ModelResolver::OPTION), Locked]
        private ProjectExportAttemptResolver $attempt,

        // ----------[ Dependencies ]----------

        private ProjectExportCatalogue $exports,
        #[Resolver]
        private HostMachineFolderResolver $hostMachineFolderResolver,

    ) {}

    /**
     * @return Generator<int, RequestProjectExportCommand, mixed, string>
     *
     * @throws ProjectFolderRefused when the request ended or reported nothing
     */
    public function handle(ConfirmProjectExportAttemptCommand $command): Generator
    {
        $refusal = ProjectFolderRefused::attemptEnded();
        $attempt = $this->attempt->resolve()->getOrThrow($refusal);

        if ($attempt->isFromHostMachine()) {
            return $this->linkFromHostMachine($attempt);
        }

        $path = (string) $attempt->reported_path;
        $exportId = $this->exports->freeIdFor($path);

        yield new RequestProjectExportCommand($exportId, $path);

        $attempt->confirm($exportId);

        return $exportId;
    }

    /**
     * A folder on another machine becomes a project of its own, linked to that machine and path; nothing is added to
     * the journal's machine.
     *
     * @throws ProjectFolderRefused when nothing was reported, or the request ended
     */
    private function linkFromHostMachine(ProjectExportAttempt $attempt): string
    {
        $attempt->confirmLink();
        $path = (string) $attempt->reported_path;

        if ($attempt->folder_key_digest !== null) {
            $found = $this->hostMachineFolderResolver->linkedByKeyDigest($attempt->folder_key_digest)->optional()->resolve();

            if ($found->isDefined()) {
                $folder = $found->get();
                $this->assertMatchesLink($attempt, $folder);

                return $folder->project_id;
            }
        }

        $project = Project::create("host-machine-folder:{$attempt->id}", basename($path));
        HostMachineFolder::create($attempt, $project);

        return $project->id;
    }

    private function assertMatchesLink(ProjectExportAttempt $attempt, HostMachineFolder $folder): void
    {
        if (! $folder->owningActor()->isSameAs($attempt->actor()) || $folder->path !== $attempt->reported_path) {
            throw ProjectFolderRefused::keyBelongsToAnotherFolder();
        }
    }
}
