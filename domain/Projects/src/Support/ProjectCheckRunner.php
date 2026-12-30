<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Contracts\ShortLivedContainerRunner;
use App\Engine\Docker\Dto\ContainerLimit;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Docker\Dto\DockerImage;
use App\Engine\Docker\Dto\EnvironmentVariableBag;
use App\Engine\Docker\Dto\Mount;
use App\Engine\Docker\Exceptions\ImageBuildFailed;
use App\Engine\Domains\ActorIds;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Http\Data\CreationOptionData;
use Domain\Automation\AutomationDomain;
use Domain\Automation\Contracts\RunsReadOnly;
use Domain\Automation\Data\CheckResultData;
use Domain\Automation\Dto\BoundedCheck;
use Domain\Automation\Enums\CheckStatus;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxMemberFilters;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Projects\Contracts\WorkingProjectReader;
use Domain\Projects\Data\FolderWorkData;
use Domain\Projects\Enums\FolderAccess;
use Domain\Projects\Enums\StorageType;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectCheckout;
use Domain\Projects\Models\ProjectLink;
use Domain\Projects\Policies\ProjectPolicy;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Stringable;
use Override;

/**
 * Runs check commands in the same project sources used for project work.
 */
#[RequiresOptionalDomain(AutomationDomain::class)]
final readonly class ProjectCheckRunner implements RunsReadOnly
{
    /**
     * The image of the existing linked-folder command runner.
     */
    private const string IMAGE = 'journal-folder-work';

    /**
     * What a machine gets beside the time of the check itself, to take the command and to say that it ended.
     */
    private const int MACHINE_SECONDS = 12;

    private const string LOOK_COMMAND = 'test ! -d .journal';

    /**
     * How long, in seconds, the look for the `.journal` folder may take.
     */
    private const int LOOK_SECONDS = 15;

    public function __construct(
        private ProjectPolicy $policy,
        private AgentsApi $agents,
        private InboxesApi $inboxes,
        private WorkingProjectReader $workingProjects,
        private FolderWorkQueue $queue,
        private FolderSourceResolver $sources,
        private DockerService $docker,
        private ShortLivedContainerRunner $containers,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function serves(RecordReference $target): bool
    {
        return $target->isOf(Project::class);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function allows(Actor $actor, RecordReference $target): bool
    {
        return Project::findById($target->id)->filter($this->mayRun($actor, ?))->isDefined();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function nameOf(RecordReference $target): Option
    {
        return Project::findById($target->id)->map(static fn (Project $project): string => $project->name);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function choices(Actor $actor, RecordReference $home): array
    {
        $owners = $this->agents->findMany(AgentFilters::forActors($actor->actorId()))
            ->flatMap(static fn (AgentContract $agent): array => [...$agent->ownerActorId])
            ->all();

        $owners[] = $actor->actorId();

        $projects = Project::query()->whereIn('actor_id', $owners)->newestNumberFirst()->limit(100)->get();
        $choices = [];

        foreach ($this->projectOf($actor, $home) as $project) {
            $choices[$project->id] = self::choice($project);
        }

        foreach ($projects as $project) {
            if ($this->mayRun($actor, $project)) {
                $choices[$project->id] = self::choice($project);
            }
        }

        return array_values($choices);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function ownChoice(Actor $actor, RecordReference $home): Option
    {
        return $this->projectOf($actor, $home)->map(self::choice(...));
    }

    /**
     * The project of the chat, which is that of its assignment or the one its agent works in, when the actor may run a
     * command there.
     *
     * @param  Actor  $actor
     * @param  RecordReference  $home
     * @return Option<Project>
     */
    private function projectOf(Actor $actor, RecordReference $home): Option
    {
        if (! $home->isOf(Inbox::class)) {
            return new None();
        }

        return Project::query()->withAssignment($home->id)->option()
            ->orElse($this->workingProjectIn($home->id))
            ->filter($this->mayRun($actor, ?));
    }

    /**
     * The project the agent of the chat works in now, or while it rests the one it has a copy of; none without either.
     *
     * @param  string  $inboxId
     * @return Option<Project>
     */
    private function workingProjectIn(string $inboxId): Option
    {
        $members = $this->inboxes->findMembers(InboxMemberFilters::inInbox($inboxId), new ActorIds());

        return $this->agents->findFirst(AgentFilters::forActors($members)->undismissed())
            ->flatMap(fn (AgentContract $agent): Option => $this->workingProjects->projectOf($agent->actorId)
                ->orElse(self::checkedOutBy($agent->actorId)))
            ->flatMap(Project::findById(...));
    }

    /**
     * The project of the copy the agent works in at its next turn.
     *
     * @param  string  $actorId
     * @return Option<string>
     */
    private static function checkedOutBy(string $actorId): Option
    {
        return ProjectCheckout::query()->activeOf($actorId)->option()
            ->map(static fn (ProjectCheckout $checkout): string => $checkout->project_id);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function run(Actor $actor, RecordReference $target, string $command): CheckResultData
    {
        return $this->runWith($actor, $target, $command, FolderAccess::Writable);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function canRunReadOnly(RecordReference $target): bool
    {
        return Project::findById($target->id)
            ->filter(static fn (Project $project): bool => ! $project->holdingProject()->isLinked())
            ->isDefined();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function runReadOnly(Actor $actor, RecordReference $target, string $command): CheckResultData
    {
        return $this->runWith($actor, $target, $command, FolderAccess::ReadOnly);
    }

    /**
     * Runs the command with the access to the folder of the project; a linked folder is always writable.
     */
    private function runWith(
        Actor $actor,
        RecordReference $target,
        string $command,
        FolderAccess $access,
    ): CheckResultData {
        $project = Project::findById($target->id)->filter($this->mayRun($actor, ?))
            ->getOrThrow(new AuthorizationException());

        $project = $project->holdingProject();
        $bounded = new BoundedCheck(escapeshellarg($command))->line();

        try {
            if ($project->isLinked()) {
                return $this->onMachine($actor, $project, $bounded);
            }

            return $this->inContainer($project, $bounded, $access);
        } catch (ConnectionException) {
            return self::waiting();
        } catch (ProjectRefused) {
            return self::missingFolder();
        } catch (ImageBuildFailed $failure) {
            return CheckResultData::from([
                'status' => CheckStatus::CouldNotRun,
                'output' => $failure->getMessage(),
                'reason' => __('automation.check.reason.cannot_start'),
            ]);
        } catch (RequestException $failure) {
            report($failure);

            return CheckResultData::from([
                'status' => CheckStatus::CouldNotRun,
                'reason' => __('automation.check.reason.cannot_start'),
            ]);
        }
    }

    /**
     * The project and the project that owns its folder must both allow the command.
     */
    private function mayRun(Actor $actor, Project $project): bool
    {
        return $this->policy->update($actor, $project) && $this->policy->update($actor, $project->holdingProject());
    }

    /**
     * The project as a check target.
     */
    private static function choice(Project $project): CreationOptionData
    {
        $target = RecordReference::to(Project::class, $project->id);

        return CreationOptionData::from([
            'value' => $target->toText(),
            'label' => $project->name,
        ]);
    }

    /**
     * Enqueues work on the linked machine and follows it until it ends or the machine drops out.
     */
    private function onMachine(Actor $actor, Project $project, string $command): CheckResultData
    {
        $digest = $project->findLink()->flatMap(static fn (ProjectLink $link) => $link->agents_key_digest);

        if ($digest->isEmpty() || ! $this->queue->isOnline($digest->get())) {
            return self::waiting();
        }

        $key = $digest->get();

        try {
            $id = $this->queue->add($key, $actor->actorId(), $command);
        } catch (ProjectRefused) {
            return self::waiting();
        }

        try {
            $work = $this->queue->follow($key, $id, BoundedCheck::SECONDS + self::MACHINE_SECONDS);

            return $work->filter(static fn (FolderWorkData $found): bool => $found->isOver())
                ->map(fn (FolderWorkData $ended): CheckResultData => $this->resultOf($ended))
                ->getOrCall(self::waiting(...));
        } finally {
            $this->queue->stop($key, $id);
        }
    }

    /**
     * What came of a command the machine is done with.
     */
    private function resultOf(FolderWorkData $work): CheckResultData
    {
        if ($work->folderMissing) {
            return self::missingFolder();
        }

        $output = $this->queue->outputOf($work->id)->getOrElse('');

        return $work->exitCode->map(BoundedCheck::resultOf(?, $output))->getOrCall(self::waiting(...));
    }

    /**
     * Runs in a temporary container with the project's current source mounted.
     */
    private function inContainer(Project $project, string $command, FolderAccess $access): CheckResultData
    {
        $storage = $project->checkoutSource();

        if ($storage->type->is(StorageType::Volume)) {
            $found = $this->docker->inspectVolume($storage->location);

            if ($found->filter($storage->isHeldBy(...))->isEmpty()) {
                return self::missingFolder();
            }
        }

        $folder = ProjectFolderSource::FOLDER;
        $mount = $this->sources->sourceOf($storage->asResource())->mountAt($folder, $access === FolderAccess::ReadOnly);
        $name = BoundedCheck::containerName();
        $image = new DockerImage(self::IMAGE, base_path('domain/Projects/resources/terminal/folder-work/Dockerfile'));

        $this->docker->buildImage($image);

        $mounts = [$mount];

        if ($access === FolderAccess::Writable || $this->holdsJournalFolder($mount)) {
            $mounts[] = Mount::mask("{$folder}/.journal");
        }

        $start = self::isolated($name, ['sh', '-c', $command], $mounts);
        $printed = new Stringable();

        $code = $this->containers->probeImage($start, BoundedCheck::SECONDS + 5, function (string $chunk) use (&$printed): void {
            self::keepEnd($printed, $chunk);
        });

        $output = $printed->toString();

        return $code->map(BoundedCheck::resultOf(
            ?, $output))->getOrCall(static fn (): CheckResultData => CheckResultData::timedOut($output));
    }

    /**
     * Whether the project holds a `.journal` folder; only Docker reaches it, so a short container looks.
     */
    private function holdsJournalFolder(Mount $mount): bool
    {
        $look = ['sh', '-c', self::LOOK_COMMAND];
        $start = self::isolated(BoundedCheck::containerName(), $look, [$mount]);
        $code = $this->containers->probeImage($start, self::LOOK_SECONDS, static function (string $chunk): void {});

        return $code->filter(static fn (int $ended): bool => $ended === 0)->isEmpty();
    }

    /**
     * A container that runs the command in the project's folder, apart from everything else.
     *
     * @param  string  $name
     * @param  list<string>  $command
     * @param  list<Mount>  $mounts
     * @return ContainerStart
     */
    private static function isolated(string $name, array $command, array $mounts): ContainerStart
    {
        $environment = new EnvironmentVariableBag();

        $start = new ContainerStart(
            image: self::IMAGE,
            name: $name,
            command: $command,
            environment: $environment->with('HOME', '/tmp'),
            mounts: $mounts,
            workingFolder: new Some(ProjectFolderSource::FOLDER),
        );

        return $start->isolatedWithin(ContainerLimit::of(2, 4));
    }

    /**
     * The folder is temporarily unreachable.
     */
    private static function waiting(): CheckResultData
    {
        return CheckResultData::waiting();
    }

    /**
     * A reachable machine has lost or replaced the folder.
     */
    private static function missingFolder(): CheckResultData
    {
        return CheckResultData::from([
            'status' => CheckStatus::CouldNotRun,
            'reason' => __('automation.check.reason.folder_missing'),
        ]);
    }

    /**
     * Adds the chunk to what was printed and keeps only its end.
     */
    private static function keepEnd(Stringable &$printed, string $chunk): void
    {
        $printed = $printed->append($chunk)->substr(-16000);
    }
}
