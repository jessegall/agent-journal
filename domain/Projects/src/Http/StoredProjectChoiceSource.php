<?php

declare(strict_types=1);

namespace Domain\Projects\Http;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Attributes\ReloadSignal;
use App\Enums\Icon;
use App\Http\Data\CreationOptionData;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\ProjectChoiceSource;
use Domain\Chat\Data\ProjectChoiceData;
use Domain\Chat\Data\ProjectLocationData;
use Domain\Projects\Contracts\SetupOptionReader;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Data\LocalChatStartData;
use Domain\Projects\Dto\ProjectSource;
use Domain\Projects\Enums\FolderMode;
use Domain\Projects\Events\ProjectRecordEvent;
use Domain\Projects\Events\StorageLockEvent;
use Domain\Projects\Events\StorageWorkEvent;
use Domain\Projects\Http\Support\ProjectImportReader;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectCheckout;
use Domain\Projects\Models\ProjectFolderAgent;
use Domain\Projects\Models\ProjectLink;
use Domain\Projects\Models\ProjectStorage;
use Domain\Projects\Models\StorageLock;
use Domain\Projects\Support\FolderAgentReader;
use Domain\Projects\Support\RepositoryHostReader;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Override;

/**
 * Every project, to choose from by its name, with where its files are and the workspaces it offers.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
#[ReloadSignal(ProjectRecordEvent::class, StorageLockEvent::class, StorageWorkEvent::class)]
final readonly class StoredProjectChoiceSource implements ProjectChoiceSource
{
    public function __construct(
        private SetupOptionReader $setupOptions,
        private LocalChatStart $localChat,
        private FolderAgentReader $folderAgents,
        private RepositoryHostReader $hosts,
        private ProjectImportReader $imports,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function choicesFor(Actor $actor): array
    {
        return [...$this->projectChoicesFor($actor), ...$this->connectChoices()];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function startSection(Request $request): LocalChatStartData
    {
        return $this->localChat->section($request);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function startSignals(Request $request): array
    {
        return $this->localChat->reloadSignals($request);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function offers(string $projectId, Option $folder = new None()): bool
    {
        $isFolderKnown = $folder->isEmpty() || $folder->flatMap(FolderMode::findChosen(...))->isDefined();

        if (! $isFolderKnown) {
            return false;
        }

        return Project::query()->withReadySource()->whereKey($projectId)->exists()
            || Project::query()->allowingFolderAgents()->whereKey($projectId)->exists();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function locationOf(string $actorId): Option
    {
        $checkout = ProjectCheckout::query()->activeOf($actorId)->option();

        $machineAgent = $this->folderAgents->findOfActor($actorId);

        return $checkout->map(self::projectOfCheckout(...))
            ->orElse($machineAgent->map(static fn (ProjectFolderAgent $agent): Project => $agent->root))
            ->map(self::locationOfProject(...));
    }

    /**
     * The projects the actor can work in, those with Git first, and last the taken ones and those whose files are not
     * ready.
     *
     * @param  Actor  $actor
     * @return list<ProjectChoiceData>
     */
    private function projectChoicesFor(Actor $actor): array
    {
        $readyProjects = Project::query()->withReadySource()->with(['link', 'readySources'])->inPartsById();
        $projects = $readyProjects->sortBy(self::gitFirst(...))->values()->all();
        $locks = StorageLock::queryUnder(Project::query())->heldByOthersThan($actor->actorId())->inTurn()->get();

        $localProjects = Project::query()->linkedWithoutReadySource()->with('link')->inPartsById()->all();

        $unreadyProjects = Project::query()
            ->unlinkedWithoutReadySource()
            ->with(['runningOperations', 'lastFill'])
            ->inPartsById()
            ->all();

        $readyChoices = array_map($this->choiceOf(?, $locks), $projects);
        $localChoices = array_map(self::localChoiceOf(...), $localProjects);

        $unreadyChoices = array_map($this->unreadyChoiceOf(...), $unreadyProjects);

        $choices = [...$readyChoices, ...$localChoices, ...$unreadyChoices];

        usort($choices, self::usableFirst(...));

        return $choices;
    }

    /**
     * The ways to connect a project as choices.
     *
     * @return list<ProjectChoiceData>
     */
    private function connectChoices(): array
    {
        $choices = [];

        foreach ($this->setupOptions->projectListWays() as $way) {
            foreach ($way->projectListOption() as $option) {
                $choices[] = ProjectChoiceData::connecting(
                    $option,
                    $way->createHref(),
                    CreateProjectData::NAME_LIMIT,
                    $way->menu(),
                );
            }
        }

        return $choices;
    }

    /**
     * The project the checkout was made from.
     */
    private static function projectOfCheckout(ProjectCheckout $checkout): Project
    {
        return $checkout->project;
    }

    /**
     * The project as a page names it.
     */
    private static function locationOfProject(Project $project): ProjectLocationData
    {
        return ProjectLocationData::from([
            'value' => $project->id,
            'label' => $project->name,
            'href' => $project->address(),
        ]);
    }

    /**
     * The project as a choice: its source icon and line, and the folders it offers beside the locks of other actors.
     *
     * @param  Project  $project
     * @param  Collection<int, StorageLock>  $locks
     * @return ProjectChoiceData
     */
    private function choiceOf(Project $project, Collection $locks): ProjectChoiceData
    {
        $link = Option::fromValue($project->link);
        $remote = $project->remoteAddress();
        $isFolderOffered = ! $locks->contains(self::isLockNear(?, $project->readySources->firstOrFail()));
        $isCopyOffered = self::isCopyOffered($link, $remote);
        $isUnavailable = ! $isFolderOffered && ! $isCopyOffered;
        $source = $this->hosts->namedSourceOf(ProjectSource::from($project), $remote);
        $line = self::shownLineOf($source->line(), $isUnavailable);
        $icon = $source->type->icon();

        $option = self::optionOf($project, $line, $isUnavailable, $icon);

        $folder = $isFolderOffered ? self::folderOption() : self::takenFolderOption();

        $folders = [$folder, self::copyOptionOf($isCopyOffered)];
        $terminalCommand = $project->linkedFolder()->map(self::startCommandIn(...));

        return ProjectChoiceData::withFolders($option, $folders, $terminalCommand);
    }

    /**
     * The project's own folder as a choice.
     */
    private static function folderOption(): CreationOptionData
    {
        return self::optionOfMode(FolderMode::ProjectFolder, __('projects.choices.folder.line'), false);
    }

    /**
     * The project's own folder as a choice that is taken, as another agent works in it.
     */
    private static function takenFolderOption(): CreationOptionData
    {
        return self::optionOfMode(FolderMode::ProjectFolder, __('projects.choices.folder.busy'), true);
    }

    /**
     * A separate copy of the project as a choice, with why none can be made of a project without Git.
     */
    private static function copyOptionOf(bool $isCopyOffered): CreationOptionData
    {
        if (! $isCopyOffered) {
            return self::optionOfMode(FolderMode::SeparateCopy, __('projects.choices.copy.unavailable'), true);
        }

        return self::optionOfMode(FolderMode::SeparateCopy, __('projects.choices.copy.line'), false);
    }

    /**
     * The mode of a folder as a choice, with its line.
     */
    private static function optionOfMode(FolderMode $mode, string $note, bool $isUnavailable): CreationOptionData
    {
        return CreationOptionData::from([
            'value' => $mode->value,
            'label' => $mode->label(),
            'note' => $note,
            'isUnavailable' => $isUnavailable,
        ]);
    }

    /**
     * A project whose files stay on the user's machine as a choice: its chat starts here when agents may work there, else
     * on the machine, from the line that opens the journal in its folder.
     */
    private static function localChoiceOf(Project $project): ProjectChoiceData
    {
        $folder = $project->linkedFolder()->get();
        $option = self::optionOf($project, ProjectSource::from($project)->line(), false, Icon::Laptop);

        $startCommand = self::startCommandIn($folder);

        if ($project->getLink()->allowsAgents()) {
            return ProjectChoiceData::withFolders($option, [self::folderOption()], new Some($startCommand));
        }

        return ProjectChoiceData::withStartCommand($option, $startCommand);
    }

    /**
     * The project whose files are not ready as a choice that cannot be used yet, with whether they are being prepared.
     */
    private function unreadyChoiceOf(Project $project): ProjectChoiceData
    {
        $line = self::unreadyLineOf($project);
        $option = self::optionOf($project, $line, true, Icon::Project);

        return ProjectChoiceData::unready($option, $this->imports->retryOf($project));
    }

    /**
     * Whether the files of the project are being prepared, or why it cannot be used.
     */
    private static function unreadyLineOf(Project $project): string
    {
        if ($project->lastFill?->hasFailed() === true) {
            return __('projects.choices.copy_failed_line');
        }

        if ($project->runningOperations->isNotEmpty()) {
            return __('projects.choices.preparing_line');
        }

        return __('projects.choices.unready_line');
    }

    /**
     * The line that starts the journal in the folder, with the folder quoted for the shell.
     */
    private static function startCommandIn(string $folder): string
    {
        $quotedFolder = escapeshellarg($folder);

        return "cd {$quotedFolder} && journal";
    }

    /**
     * Whether a separate copy can be made: refused only for a folder on the user's machine that reported no repository,
     * as Git is read from no other source before it is copied.
     *
     * @param  Option<ProjectLink>  $link
     * @param  Option<string>  $remote
     * @return bool
     */
    private static function isCopyOffered(Option $link = new None(), Option $remote = new None()): bool
    {
        $isLinkedFolder = $link->flatMap(self::folderOf(...))->isDefined();

        return $remote->isDefined() || ! $isLinkedFolder;
    }

    /**
     * The folder the link reported on the user's machine; none while it waits.
     *
     * @param  ProjectLink  $link
     * @return Option<string>
     */
    private static function folderOf(ProjectLink $link): Option
    {
        return $link->folder;
    }

    /**
     * What puts a project with a Git repository first, and those alike by name.
     *
     * @param  Project  $project
     * @return array{bool, string}
     */
    private static function gitFirst(Project $project): array
    {
        return [$project->remoteAddress()->isEmpty(), $project->name];
    }

    /**
     * The line under the project: where its files are, and why it cannot be chosen now when it cannot.
     */
    private static function shownLineOf(string $sourceLine, bool $isUnavailable): string
    {
        if ($isUnavailable) {
            return __('projects.choices.busy_line', ['source' => $sourceLine]);
        }

        return $sourceLine;
    }

    /**
     * The project as an option with its line and icon, which can be chosen or not.
     */
    private static function optionOf(
        Project $project,
        string $line,
        bool $isUnavailable,
        Icon $icon,
    ): CreationOptionData {
        return CreationOptionData::from([
            'value' => $project->id,
            'label' => $project->name,
            'note' => $line,
            'isUnavailable' => $isUnavailable,
            'icon' => $icon,
        ]);
    }

    /**
     * Orders a choice that cannot be used now after every one that can, keeping the order within each.
     */
    private static function usableFirst(ProjectChoiceData $first, ProjectChoiceData $second): int
    {
        return $first->option->isUnavailable <=> $second->option->isUnavailable;
    }

    /**
     * Whether the lock is on the folder of the storage or one that overlaps it.
     */
    private static function isLockNear(StorageLock $lock, ProjectStorage $storage): bool
    {
        return $lock->isNear($storage);
    }
}
