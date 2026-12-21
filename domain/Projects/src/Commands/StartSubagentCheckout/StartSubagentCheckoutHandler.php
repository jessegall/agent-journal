<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\StartSubagentCheckout;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Docker\Contracts\VolumeDiskReader;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Projects\WorkingFolderReader;
use App\Engine\Records\Contracts\LinkReader;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Settings\Contracts\InstallationId;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Projects\Data\CreateProjectCheckoutData;
use Domain\Projects\Data\StartSubagentCheckoutData;
use Domain\Projects\Dto\CheckoutLocation;
use Domain\Projects\Dto\Installation;
use Domain\Projects\Enums\DispatchMode;
use Domain\Projects\Enums\FolderMode;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Jobs\PrepareProjectCheckout;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectCheckout;
use Domain\Projects\Support\CheckoutGitRunner;
use Domain\Projects\Support\FolderSourceResolver;
use Generator;
use Illuminate\Container\Attributes\Config;

#[Handles(StartSubagentCheckoutCommand::class)]
final readonly class StartSubagentCheckoutHandler extends CommandHandler
{
    public function __construct(
        private VolumeDiskReader $disk,
        private FolderSourceResolver $folderSources,
        private CheckoutGitRunner $git,
        private InstallationId $installation,
        private LinkReader $links,
        #[Config('projects.volume_bytes')]
        private int $neededBytes,
    ) {}

    /**
     * The subagent's share of the checkout its parent's run mounted, or its own copy of it on a branch of its own from the
     * commit the parent stands on, linked to its assignment and prepared by its job after the commit. A subagent
     * that only reads gets none when the run works in no project; one that writes is then refused. A terminal works in a
     * folder of its user's own machine and mounts nothing: its subagent gets a copy of the project of its chat.
     *
     * @param  StartSubagentCheckoutCommand  $command
     * @param  DriverRun  $run
     * @param  Actor  $childActor
     * @param  InboxContract  $inbox
     * @param  StartSubagentCheckoutData  $data
     * @return Generator<mixed, PrepareProjectCheckout, mixed, Option<ProjectCheckout>>
     */
    public function handle(
        StartSubagentCheckoutCommand $command,
        DriverRun $run,
        Actor $childActor,
        InboxContract $inbox,
        StartSubagentCheckoutData $data,
    ): Generator {
        $mounted = ProjectCheckout::query()->forRun($run)->lockForUpdate()->option();

        $worksInProject = $run->working_folder->reject(WorkingFolderReader::SCRATCH_FOLDER)->isDefined();

        if ($data->mode->is(DispatchMode::Direct) && ! $worksInProject) {
            return None::create();
        }

        if ($mounted->isEmpty()) {
            $project = $this->projectOfTerminal($run)->getOrThrow(ProjectRefused::noCheckout());
            $copy = $this->copyOfProject($project, $childActor, $inbox);

            yield new PrepareProjectCheckout($copy->project_id, $copy->operation_id);

            return new Some($copy);
        }

        $owner = $mounted->get();

        if ($data->mode->is(DispatchMode::Direct)) {
            return new Some(ProjectCheckout::createShare(
                $childActor,
                $owner,
                CheckoutLocation::reader($command->inboxId),
            ));
        }

        $parentFolder = $this->folderSources->gitFolderOf($owner->storage->asResource());
        $start = $this->git->read($parentFolder);

        $copy = $owner->project->startCheckoutFor(
            $childActor,
            CreateProjectCheckoutData::fromFolderMode(FolderMode::Worktree),
            Installation::of($this->installation),
            $this->disk->space(),
            $this->neededBytes,
            new Some($owner),
        );

        $copy->linkAssignment($inbox, $start);

        yield new PrepareProjectCheckout($copy->project_id, $copy->operation_id);

        return new Some($copy);
    }

    /**
     * The project of the chat a terminal works for; none for any other run.
     *
     * @param  DriverRun  $run
     * @return Option<Project>
     */
    private function projectOfTerminal(DriverRun $run): Option
    {
        return InboxSubject::inboxIdOf($run->subject)
            ->filter(static fn (): bool => $run->type->is(DriverRunType::Terminal))
            ->flatMap(fn (string $inboxId): Option => $this->projectAbout(RecordReference::to(Inbox::class, $inboxId)));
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
     * The subagent's own copy of the project's folder as it was committed last; refused, with where to change it, while
     * agents cannot reach the folder.
     */
    private function copyOfProject(Project $project, Actor $childActor, InboxContract $inbox): ProjectCheckout
    {
        $source = $project->firstReadySource()->getOrThrow(ProjectRefused::folderNotShared($project));
        $start = $this->git->read($this->folderSources->gitFolderOf($source->asResource()));

        $copy = $project->startCheckoutFor(
            $childActor,
            CreateProjectCheckoutData::fromFolderMode(FolderMode::Worktree),
            Installation::of($this->installation),
            $this->disk->space(),
            $this->neededBytes,
        );

        $copy->linkAssignment($inbox, $start);

        return $copy;
    }
}
