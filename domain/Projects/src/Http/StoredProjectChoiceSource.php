<?php

declare(strict_types=1);

namespace Domain\Projects\Http;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Parsing\MatchRemover;
use App\Engine\Records\Attributes\ReloadSignal;
use App\Engine\Records\RecordReference;
use App\Enums\Icon;
use App\Http\Data\CreationOptionData;
use App\Http\Data\PageActionData;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\ProjectChoiceSource;
use Domain\Chat\Data\LocalProjectStartData;
use Domain\Chat\Data\ProjectChoiceData;
use Domain\Chat\Data\ProjectLocationData;
use Domain\Projects\Contracts\SetupOptionReader;
use Domain\Projects\Data\SetupProjectData;
use Domain\Projects\Enums\FolderMode;
use Domain\Projects\Enums\ProjectSourceType;
use Domain\Projects\Enums\StorageType;
use Domain\Projects\Events\ProjectEvent;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectCheckout;
use Domain\Projects\Models\ProjectLink;
use Domain\Projects\Models\ProjectStorage;
use Domain\Projects\Models\StorageLock;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Collection;
use Override;

/**
 * Every project, to choose from by its name, with where its files are and the workspaces it offers.
 */
#[ReloadSignal(ProjectEvent::class)]
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class StoredProjectChoiceSource implements ProjectChoiceSource
{
    /**
     * The host whose repositories are written without it, as owner/repository.
     */
    private const string FAMILIAR_HOST = 'github.com';

    public function __construct(private SetupOptionReader $setupOptions) {}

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
    public function localStart(Session $session): LocalProjectStartData
    {
        $option = CreationOptionData::from([
            'value' => 'local-start',
            'label' => __('projects.choices.local_start_label'),
            'note' => __('projects.choices.local_start_line'),
            'icon' => Icon::Laptop,
        ]);

        $project = SetupProjectData::fromSession($session)->flatMap(self::projectOf(...));
        $command = $project->flatMap(static fn (Project $waiting): Option => $waiting->linkAndOpenCommand());
        $expiresAt = $command->flatMap(static fn (): Option => $project->get()->linkCodeExpiry());
        $renewal = $project->filter(self::hasEndedCommand(...))->map(self::renewalOf(...));
        $projectReference = $project->map(self::referenceOf(...));
        $startedAt = $project->map(static fn (Project $waiting): int => $waiting->created_at->getTimestamp());

        return LocalProjectStartData::builder()
            ->option($option)
            ->startLabel(__('projects.choices.local_start.start_label'))
            ->createHref(route('setup.connect.local.store'))
            ->command($command)
            ->expiresAt($expiresAt)
            ->renewal($renewal)
            ->endedTitle(__('projects.pages.setups.local.ended_title'))
            ->endedText(__('projects.pages.setups.local.ended_text'))
            ->connectingTitle(__('projects.choices.local_start.connecting_title'))
            ->commandLine(__('projects.choices.local_start_command_line'))
            ->waitingLabel(__('projects.pages.setups.local.waiting_label'))
            ->expiresLabel(__('projects.pages.setups.local.expires_label'))
            ->copyLabel(__('projects.pages.setups.local.copy_label'))
            ->copiedLabel(__('projects.pages.setups.local.copied_label'))
            ->cancelLabel(__('projects.choices.local_start.cancel_label'))
            ->cancelHref(route('setup.connect.local.destroy'))
            ->project($projectReference)
            ->startedAt($startedAt)
            ->build();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function offers(string $projectId, Option $folder = new None()): bool
    {
        $isFolderKnown = $folder->isEmpty() || $folder->flatMap(FolderMode::findChosen(...))->isDefined();

        return $isFolderKnown && Project::query()->withReadySource()->whereKey($projectId)->exists();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function locationOf(string $actorId): Option
    {
        $checkout = ProjectCheckout::query()->activeOf($actorId)->option();

        return $checkout->map(self::projectOfCheckout(...))->map(self::locationOfProject(...));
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
        $readyProjects = Project::query()->withReadySource()->get()->load(['link', 'readySources']);
        $projects = $readyProjects->sortBy(self::gitFirst(...))->values()->all();
        $locks = StorageLock::queryUnder(Project::query())->heldByOthersThan($actor->actorId())->get();

        $localProjects = Project::query()->linkedWithoutReadySource()->get()->load('link')->all();
        $unreadyProjects = Project::query()->unlinkedWithoutReadySource()->get()->load('runningOperations')->all();

        $readyChoices = array_map(self::choiceOf(?, $locks), $projects);
        $localChoices = array_map(self::localChoiceOf(...), $localProjects);

        $unreadyChoices = array_map(self::unreadyChoiceOf(...), $unreadyProjects);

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
        return array_map(self::connectChoiceOf(...), $this->setupOptions->projectListOptions());
    }

    /**
     * The project the checkout is of.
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
            'label' => $project->name,
            'href' => $project->address(),
        ]);
    }

    /**
     * The project the session keeps for its setup, while it exists.
     *
     * @param  SetupProjectData  $kept
     * @return Option<Project>
     */
    private static function projectOf(SetupProjectData $kept): Option
    {
        return Project::query()->whereKey($kept->projectId)->option();
    }

    /**
     * The project as a choice: its source icon and line, and the folders it offers beside the locks of other actors.
     *
     * @param  Project  $project
     * @param  Collection<int, StorageLock>  $locks
     * @return ProjectChoiceData
     */
    private static function choiceOf(Project $project, Collection $locks): ProjectChoiceData
    {
        $link = Option::fromValue($project->link);
        $remote = $project->remoteAddress();
        $isFolderOffered = ! $locks->contains(self::isLockNear(?, $project->readySources->firstOrFail()));
        $isCopyOffered = self::isCopyOffered($link, $remote);
        $isUnavailable = ! $isFolderOffered && ! $isCopyOffered;
        $sourceLine = self::lineOf($project, $link, $remote);
        $line = self::shownLineOf($sourceLine, $isUnavailable);
        $icon = self::sourceTypeOf($project, $link, $remote)->icon();

        $option = self::optionOf($project, $line, $isUnavailable, $icon);

        $folders = [self::folderOptionOf($isFolderOffered), self::copyOptionOf($isCopyOffered)];

        return ProjectChoiceData::withFolders($option, $folders);
    }

    /**
     * The item that connects a project, at the end of the list.
     */
    private static function connectChoiceOf(CreationOptionData $option): ProjectChoiceData
    {
        return ProjectChoiceData::connecting($option);
    }

    /**
     * The project's own folder as a choice, with why it is taken while another agent works in it.
     */
    private static function folderOptionOf(bool $isFolderOffered): CreationOptionData
    {
        if (! $isFolderOffered) {
            return self::optionOfMode(FolderMode::ProjectFolder, __('projects.choices.folder.busy'), true);
        }

        return self::optionOfMode(FolderMode::ProjectFolder, __('projects.choices.folder.line'), false);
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
     * A project whose files stay on the user's machine as a choice: its chat starts there, from the line that opens the
     * journal in its folder.
     */
    private static function localChoiceOf(Project $project): ProjectChoiceData
    {
        $folder = $project->linkedFolder()->get();
        $line = __('projects.choices.source.machine', ['folder' => self::homeShortened($folder)]);
        $option = self::optionOf($project, $line, false, Icon::Laptop);

        $startCommand = self::startCommandIn($folder);

        return ProjectChoiceData::withStartCommand($option, $startCommand);
    }

    /**
     * The project whose files are not ready as a choice that cannot be used yet, with whether they are being prepared.
     */
    private static function unreadyChoiceOf(Project $project): ProjectChoiceData
    {
        $line = self::unreadyLineOf($project);
        $option = self::optionOf($project, $line, true, Icon::Project);

        return ProjectChoiceData::withFolders($option, []);
    }

    /**
     * Whether the files of the project are being prepared, or why it cannot be used.
     */
    private static function unreadyLineOf(Project $project): string
    {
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
     * Where the project's files are, in one line: its Git repository, its folder on the user's machine, its folder on
     * the server, or the journal itself.
     *
     * @param  Project  $project
     * @param  Option<ProjectLink>  $link
     * @param  Option<string>  $remote
     * @return string
     */
    private static function lineOf(Project $project, Option $link = new None(), Option $remote = new None()): string
    {
        foreach ($remote as $address) {
            return __('projects.choices.source.git', ['repository' => self::repositoryOf($address)]);
        }

        foreach ($link->flatMap(self::folderOf(...)) as $folder) {
            return __('projects.choices.source.machine', ['folder' => self::homeShortened($folder)]);
        }

        foreach (self::firstSourceOf($project)->filter(self::isServerFolder(...)) as $storage) {
            return __('projects.choices.source.server', ['folder' => $storage->location]);
        }

        return __('projects.choices.source.journal');
    }

    /**
     * Where the project's files come from.
     *
     * @param  Project  $project
     * @param  Option<ProjectLink>  $link
     * @param  Option<string>  $remote
     * @return ProjectSourceType
     */
    private static function sourceTypeOf(
        Project $project,
        Option $link = new None(),
        Option $remote = new None(),
    ): ProjectSourceType {
        if ($remote->isDefined()) {
            return ProjectSourceType::Repository;
        }

        if ($link->flatMap(self::folderOf(...))->isDefined()) {
            return ProjectSourceType::Machine;
        }

        if (self::firstSourceOf($project)->filter(self::isServerFolder(...))->isDefined()) {
            return ProjectSourceType::Server;
        }

        return ProjectSourceType::Journal;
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
     * Whether the storage is a folder on the server rather than a volume.
     */
    private static function isServerFolder(ProjectStorage $storage): bool
    {
        return $storage->type->is(StorageType::Folder);
    }

    /**
     * The repository as a user writes it: owner/repository on the familiar host, the host and the path elsewhere.
     */
    private static function repositoryOf(string $remote): string
    {
        $withoutScheme = MatchRemover::remove('#^[a-z+]+://#i', $remote);
        $withoutUser = MatchRemover::remove('#^[^@/]+@#', $withoutScheme);
        $withSlash = (string) preg_replace('#^([^/:]+):(?!\d)#', '$1/', $withoutUser);
        $address = MatchRemover::remove('#(\.git)?/*$#', $withSlash);
        $familiarPrefix = self::FAMILIAR_HOST.'/';

        if (str_starts_with($address, $familiarPrefix)) {
            return substr($address, strlen($familiarPrefix));
        }

        return $address;
    }

    /**
     * The folder with a home folder on macOS or Linux written as ~.
     */
    private static function homeShortened(string $folder): string
    {
        return (string) preg_replace('#^/(Users|home)/[^/]+#', '~', $folder);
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
     * The copy of the project's files that agents work from.
     *
     * @param  Project  $project
     * @return Option<ProjectStorage>
     */
    private static function firstSourceOf(Project $project): Option
    {
        return Option::fromValue($project->readySources->first());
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

    /**
     * The project as a record reference, written type:id.
     */
    private static function referenceOf(Project $project): string
    {
        return RecordReference::of($project->holdingProject())->toText();
    }

    /**
     * Whether the project's command ran out before its folder was linked.
     */
    private static function hasEndedCommand(Project $project): bool
    {
        return $project->linkAndOpenCommand()->isEmpty() && ! $project->isLinked();
    }

    /**
     * The action that gives the project a new command.
     */
    private static function renewalOf(Project $project): PageActionData
    {
        $address = route('projects.link', $project->id);

        return PageActionData::post(__('projects.pages.setups.local.new_command_label'), $address);
    }
}
