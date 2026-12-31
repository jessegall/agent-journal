<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\StartAgentCheckout;

use App\Engine\Actors\ActorUserReader;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Projects\WorkingFolderReader;
use App\Engine\Records\Contracts\LinkReader;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Projects\Contracts\WorkingProjectReader;
use Domain\Projects\Data\CreateProjectCheckoutData;
use Domain\Projects\Data\StartAgentCheckoutData;
use Domain\Projects\Dto\CheckoutAssignment;
use Domain\Projects\Dto\CheckoutLocation;
use Domain\Projects\Dto\GitFolder;
use Domain\Projects\Enums\FolderMode;
use Domain\Projects\Enums\WorkspaceMode;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Jobs\PrepareProjectCheckout;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectCheckout;
use Domain\Projects\Support\CheckoutGitRunner;
use Domain\Projects\Support\FolderSourceResolver;
use Domain\Projects\Support\VolumeRoomReader;
use Generator;

#[Handles(StartAgentCheckoutCommand::class)]
final readonly class StartAgentCheckoutHandler extends CommandHandler
{
    public function __construct(
        private VolumeRoomReader $volumes,
        private FolderSourceResolver $folderSources,
        private CheckoutGitRunner $git,
        private LinkReader $links,
        private WorkingProjectReader $working,
        private ActorUserReader $users,
    ) {}

    /**
     * The child agent's share of the checkout its parent's run mounted, or its own copy of it on a branch of its own
     * from the commit the parent stands on. A child agent that only reads gets none when the run works in no project,
     * and one of a terminal gets a copy of the project of its chat, or reads the project's own folder. A named project
     * other than the one of the run gets the same, and a named commit is where its copy starts.
     *
     * @param  StartAgentCheckoutCommand  $command
     * @param  DriverRun  $run
     * @param  Actor  $childActor
     * @param  StartAgentCheckoutData  $data
     * @return Generator<mixed, PrepareProjectCheckout, mixed, Option<ProjectCheckout>>
     */
    public function handle(
        StartAgentCheckoutCommand $command,
        DriverRun $run,
        Actor $childActor,
        StartAgentCheckoutData $data,
    ): Generator {
        $mounted = ProjectCheckout::findMountedFor($run->asResource());
        $named = Option::given($data->project)->map($this->projectOfUser($run, ?));
        $commit = Option::given($data->commit);

        foreach ($named as $project) {
            if (! self::isMounted($project, $mounted)) {
                return yield from $this->folderOfProject($project, $childActor, $command->inboxId, $data->mode, $commit);
            }
        }

        if ($mounted->isEmpty() && $run->folder_key->isDefined()) {
            throw ProjectRefused::noCheckout();
        }

        $worksInProject = $run->working_folder->reject(WorkingFolderReader::SCRATCH_FOLDER)->isDefined();

        if ($data->mode->is(WorkspaceMode::Direct) && ! $worksInProject) {
            return None::create();
        }

        if ($mounted->isEmpty()) {
            $project = $this->projectOfTerminal($run)->getOrThrow(ProjectRefused::noCheckout());

            return yield from $this->folderOfProject($project, $childActor, $command->inboxId, $data->mode, $commit);
        }

        $owner = $mounted->get();

        if ($data->mode->is(WorkspaceMode::Direct)) {
            return new Some(ProjectCheckout::createShare(
                $childActor,
                $owner,
                CheckoutLocation::reader($command->inboxId),
            ));
        }

        $parentFolder = $this->folderSources->gitFolderOf($owner->storage->asResource());
        $this->assertHasCommit($parentFolder, $owner->project, $commit);
        $parentState = $this->git->read($parentFolder);

        // A repository the journal keeps gets its first commit when the copy is made.
        if ($parentState->commit->isEmpty() && $parentFolder->keptVolume->isEmpty()) {
            throw ProjectRefused::emptyRepository();
        }

        $copy = $owner->project->startCheckoutFor(
            $childActor,
            CreateProjectCheckoutData::fromFolderMode(FolderMode::Worktree),
            $this->volumes->room(),
            new Some($owner),
            new Some(new CheckoutAssignment($command->inboxId, $commit->orElse($parentState->commit))),
        );

        yield new PrepareProjectCheckout($copy->project_id, $copy->operation_id);

        return new Some($copy);
    }

    /**
     * The named project, refused unless it is one of the user the parent works for.
     */
    private function projectOfUser(DriverRun $run, string $projectId): Project
    {
        $userId = $this->users->userIdOf($run->actor_id);

        return Project::findById($projectId)
            ->filter(fn (Project $project): bool => $this->users->userIdOf($project->actor_id) === $userId)
            ->getOrThrow(ProjectRefused::projectNotFound());
    }

    /**
     * Whether the run mounted a checkout of the project.
     *
     * @param  Project  $project
     * @param  Option<ProjectCheckout>  $mounted
     * @return bool
     */
    private static function isMounted(Project $project, Option $mounted = new None()): bool
    {
        return $mounted->filter(
            static fn (ProjectCheckout $checkout): bool => $checkout->project_id === $project->id,
        )->isDefined();
    }

    /**
     * The child agent's folder of a project its parent's run mounted none of: the project's own folder to read, or a
     * copy of its own.
     *
     * @param  Project  $project
     * @param  Actor  $childActor
     * @param  string  $inboxId
     * @param  WorkspaceMode  $mode
     * @param  Option<string>  $commit
     * @return Generator<mixed, PrepareProjectCheckout, mixed, Option<ProjectCheckout>>
     */
    private function folderOfProject(
        Project $project,
        Actor $childActor,
        string $inboxId,
        WorkspaceMode $mode,
        Option $commit = new None(),
    ): Generator {
        if ($mode->is(WorkspaceMode::Direct)) {
            $folder = self::readingOf($project, $childActor, $inboxId);

            yield PrepareProjectCheckout::forReader($folder->project_id, $folder->operation_id);

            return new Some($folder);
        }

        $copy = $this->copyOfProject($project, $childActor, $inboxId, $commit);

        yield new PrepareProjectCheckout($copy->project_id, $copy->operation_id);

        return new Some($copy);
    }

    /**
     * The project of the chat a terminal works for, or else the one the run works in; none for any other run.
     *
     * @param  DriverRun  $run
     * @return Option<Project>
     */
    private function projectOfTerminal(DriverRun $run): Option
    {
        if ($run->type->isNot(DriverRunType::Terminal)) {
            return new None();
        }

        $linked = InboxSubject::inboxIdOf($run->subject)
            ->flatMap(fn (string $inboxId): Option => $this->projectAbout(RecordReference::to(Inbox::class, $inboxId)));

        if ($linked->isDefined()) {
            return $linked;
        }

        return $this->projectOfRun($run);
    }

    /**
     * The project the run works in, such as that of an agent without a window, whose chat is linked to none.
     *
     * @param  DriverRun  $run
     * @return Option<Project>
     */
    private function projectOfRun(DriverRun $run): Option
    {
        return $this->working->projectOfRun($run->asResource())->flatMap(Project::findById(...));
    }

    /**
     * The project the chat is about; one it only mentions is left out.
     *
     * @param  RecordReference  $chat
     * @return Option<Project>
     */
    private function projectAbout(RecordReference $chat): Option
    {
        $about = array_filter(
            $this->links->subjectsOf($chat),
            static fn (RecordReference $record): bool => $record->isOf(Project::class),
        );

        return Project::query()->whereKey(array_column($about, 'id'))->oldest('id')->option();
    }

    /**
     * The project's own folder for a child agent that only reads, so no copy is written for it; refused, with where to
     * change it, while agents cannot reach the folder.
     */
    private static function readingOf(Project $project, Actor $childActor, string $inboxId): ProjectCheckout
    {
        $project->firstReadySource()->getOrThrow(ProjectRefused::folderNotShared($project));

        return $project->startReadingFor($childActor, CheckoutLocation::reader($inboxId));
    }

    /**
     * Refuses a named commit the repository of the folder lacks; nothing to check without one.
     *
     * @param  GitFolder  $folder
     * @param  Project  $project
     * @param  Option<string>  $commit
     */
    private function assertHasCommit(GitFolder $folder, Project $project, Option $commit = new None()): void
    {
        foreach ($commit as $named) {
            if (! $this->git->hasCommit($folder, $named)) {
                throw ProjectRefused::commitNotFound($named, $project->name);
            }
        }
    }

    /**
     * The child agent's own copy of the project's folder, from the commit or else its newest one; refused, with where
     * to change it, while agents cannot reach the folder.
     *
     * @param  Project  $project
     * @param  Actor  $childActor
     * @param  string  $inboxId
     * @param  Option<string>  $commit
     * @return ProjectCheckout
     */
    private function copyOfProject(
        Project $project,
        Actor $childActor,
        string $inboxId,
        Option $commit = new None(),
    ): ProjectCheckout {
        $source = $project->firstReadySource()->getOrThrow(ProjectRefused::folderNotShared($project));

        if ($commit->isDefined()) {
            $this->assertHasCommit($this->folderSources->gitFolderOf($source->asResource()), $project, $commit);
        }

        return $project->startCheckoutFor(
            $childActor,
            CreateProjectCheckoutData::fromFolderMode(FolderMode::Worktree),
            $this->volumes->room(),
            assignment: new Some(new CheckoutAssignment($inboxId, $commit)),
        );
    }
}
