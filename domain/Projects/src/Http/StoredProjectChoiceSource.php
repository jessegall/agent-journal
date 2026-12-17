<?php

declare(strict_types=1);

namespace Domain\Projects\Http;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Records\RecordReference;
use App\Enums\Icon;
use App\Http\Data\CreationOptionData;
use App\Http\Data\LocalProjectStartData;
use App\Http\Data\ProjectChoiceData;
use App\Http\Data\ProjectPlaceData;
use App\Http\Pages\Contracts\ProjectChoiceSource;
use Domain\Projects\Data\SetupProjectData;
use Domain\Projects\Enums\StorageType;
use Domain\Projects\Events\ProjectEvent;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectLink;
use Domain\Projects\Models\ProjectStorage;
use Domain\Projects\Models\StorageLock;
use Illuminate\Contracts\Session\Session;
use Override;
use PhpOption\Option;

/**
 * Every project, to choose from by its name, with where its files are and the workspaces it offers.
 */
final readonly class StoredProjectChoiceSource implements ProjectChoiceSource
{
    /**
     * The host whose repositories are written without it, as owner/repository.
     */
    private const string FAMILIAR_HOST = 'github.com';

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function choicesFor(Actor $actor): array
    {
        $projects = Project::query()->withReadySource()->get()->all();

        usort($projects, self::gitFirst(...));

        $localProjects = Project::query()->linkedWithoutReadySource()->get()->all();

        $choices = [
            ...array_map(fn (Project $project): ProjectChoiceData => $this->choiceOf($project, $actor), $projects),
            ...array_map(self::localChoiceOf(...), $localProjects),
        ];

        usort($choices, self::usableFirst(...));

        return $choices;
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
        $command = $project->flatMap(static fn (Project $waiting): Option => $waiting->linkAndStartCommand());
        $expiresAt = $command->flatMap(static fn (): Option => $project->get()->linkCodeExpiry());
        $projectReference = $project->map(self::referenceOf(...));
        $startedAt = $project->map(static fn (Project $waiting): int => $waiting->created_at->getTimestamp());

        return LocalProjectStartData::builder()
            ->option($option)
            ->startLabel(__('projects.choices.local_start.start_label'))
            ->createHref(route('setup.connect.local.store'))
            ->command($command)
            ->expiresAt($expiresAt)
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
     * A project changes the choices: made, linked, or an agent that started or ended in it.
     */
    #[Override]
    public function invalidatedBy(): array
    {
        return [
            ProjectEvent::class,
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function offers(Actor $actor, string $projectId): bool
    {
        return Project::query()->withReadySource()->whereKey($projectId)->exists();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function placeOf(string $actorId): Option
    {
        return Project::query()->withActiveCheckoutOf($actorId)->option()->map(self::placeOfProject(...));
    }

    /**
     * The project as a page names it.
     */
    private static function placeOfProject(Project $project): ProjectPlaceData
    {
        return ProjectPlaceData::from(['label' => $project->name, 'href' => $project->address()]);
    }

    /**
     * The project the session keeps for its setup, while it exists.
     *
     * @return Option<Project>
     */
    private static function projectOf(SetupProjectData $kept): Option
    {
        return Project::query()->whereKey($kept->projectId)->option();
    }

    /**
     * The project as a choice: its source icon and line, and the workspaces it offers the actor.
     */
    private function choiceOf(Project $project, Actor $actor): ProjectChoiceData
    {
        $link = $project->findLink();
        $remote = self::remoteOf($project);
        $isFolderOffered = ! $this->isWrittenInByOthers($project, $actor);
        $isCopyOffered = self::isCopyOffered($link, $remote);
        $isUnavailable = ! $isFolderOffered && ! $isCopyOffered;
        $sourceLine = self::lineOf($project, $link, $remote);
        $line = self::shownLineOf($sourceLine, $isUnavailable);
        $icon = self::iconOf($project, $link, $remote);

        $option = self::optionOf($project, $line, $isUnavailable, $icon);

        return ProjectChoiceData::withWorkspaces($option, $isFolderOffered, $isCopyOffered);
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
    private static function lineOf(Project $project, Option $link, Option $remote): string
    {
        foreach ($remote as $address) {
            return __('projects.choices.source.git', ['repository' => self::repositoryOf($address)]);
        }

        foreach ($link->flatMap(self::folderOf(...)) as $folder) {
            return __('projects.choices.source.machine', ['folder' => self::homeShortened($folder)]);
        }

        foreach ($project->firstReadySource()->filter(self::isServerFolder(...)) as $storage) {
            return __('projects.choices.source.server', ['folder' => $storage->location]);
        }

        return __('projects.choices.source.journal');
    }

    /**
     * The icon of where the project's files are.
     *
     * @param  Project  $project
     * @param  Option<ProjectLink>  $link
     * @param  Option<string>  $remote
     * @return Icon
     */
    private static function iconOf(Project $project, Option $link, Option $remote): Icon
    {
        if ($remote->isDefined()) {
            return Icon::Branch;
        }

        if ($link->flatMap(self::folderOf(...))->isDefined()) {
            return Icon::Laptop;
        }

        if ($project->firstReadySource()->filter(self::isServerFolder(...))->isDefined()) {
            return Icon::Project;
        }

        return Icon::Journal;
    }

    /**
     * Whether a separate copy can be made: refused only for a folder on the user's machine that reported no repository,
     * as the journal knows Git of no other source before it copies one.
     *
     * @param  Option<ProjectLink>  $link
     * @param  Option<string>  $remote
     * @return bool
     */
    private static function isCopyOffered(Option $link, Option $remote): bool
    {
        $isLinkedFolder = $link->flatMap(self::folderOf(...))->isDefined();

        return $remote->isDefined() || ! $isLinkedFolder;
    }

    /**
     * The address of the Git repository the project's linked folder reported; none without one.
     *
     * @return Option<string>
     */
    private static function remoteOf(Project $project): Option
    {
        return $project->findLink()->flatMap(self::linkRemoteOf(...));
    }

    /**
     * The address of the Git repository the link reported; none when its folder is no repository.
     *
     * @return Option<string>
     */
    private static function linkRemoteOf(ProjectLink $link): Option
    {
        return $link->remote;
    }

    /**
     * The folder the link reported on the user's machine; none while it waits.
     *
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
     * The repository as a person writes it: owner/repository on the familiar host, the host and the path elsewhere.
     */
    private static function repositoryOf(string $remote): string
    {
        $withoutScheme = (string) preg_replace('#^[a-z+]+://#i', '', $remote);
        $withoutUser = (string) preg_replace('#^[^@/]+@#', '', $withoutScheme);
        $withSlash = (string) preg_replace('#^([^/:]+):(?!\d)#', '$1/', $withoutUser);
        $address = (string) preg_replace('#(\.git)?/*$#', '', $withSlash);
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
     * Orders projects with Git before the others, each group by name.
     */
    private static function gitFirst(Project $first, Project $second): int
    {
        $firstHasGit = self::remoteOf($first)->isDefined();
        $secondHasGit = self::remoteOf($second)->isDefined();

        return [
            ! $firstHasGit,
            $first->name,
        ] <=> [
            ! $secondHasGit,
            $second->name,
        ];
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
     * Whether another actor holds a lock on the project's ready copy or a folder that overlaps it.
     */
    private function isWrittenInByOthers(Project $project, Actor $actor): bool
    {
        $source = $project->checkoutSource();

        return StorageLock::query()
            ->heldNear($source->location, $source->identity)
            ->heldByOthersThan($actor->getKey())
            ->exists();
    }

    /**
     * The project as a record reference, written type:id.
     */
    private static function referenceOf(Project $project): string
    {
        return RecordReference::of($project->holdingProject())->toText();
    }
}
