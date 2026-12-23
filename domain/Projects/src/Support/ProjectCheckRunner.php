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
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Http\Data\CreationOptionData;
use Domain\Automation\AutomationDomain;
use Domain\Automation\Contracts\CheckRunner;
use Domain\Automation\Data\CheckResultData;
use Domain\Automation\Enums\CheckStatus;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Projects\Enums\StorageType;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectLink;
use Domain\Projects\Policies\ProjectPolicy;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Sleep;
use Illuminate\Support\Str;
use Override;

/** Runs check commands in the same project sources used for project work. */
#[RequiresOptionalDomain(AutomationDomain::class)]
final readonly class ProjectCheckRunner implements CheckRunner
{
    /** The image of the existing linked-folder command runner. */
    private const string IMAGE = 'journal-folder-work';

    /** The maximum time the shell itself may run. */
    private const int SECONDS = 30;

    public function __construct(
        private ProjectPolicy $policy,
        private AgentsApi $agents,
        private FolderWorkQueue $queue,
        private FolderSourceResolver $sources,
        private DockerService $docker,
        private ShortLivedContainerRunner $containers,
    ) {}

    #[Override]
    public function serves(RecordReference $target): bool
    {
        return $target->isOf(Project::class);
    }

    #[Override]
    public function allows(Actor $actor, RecordReference $target): bool
    {
        return Project::findById($target->id)->filter($this->mayRun($actor, ?))->isDefined();
    }

    #[Override]
    public function nameOf(RecordReference $target): Option
    {
        return Project::findById($target->id)->map(static fn (Project $project): string => $project->name);
    }

    #[Override]
    public function choices(Actor $actor, RecordReference $home): array
    {
        $owners = $this->agents->findMany(AgentFilters::forActors($actor->actorId()))
            ->flatMap(static fn (AgentContract $agent): array => [...$agent->ownerActorId])
            ->all();
        $owners[] = $actor->actorId();

        $current = $home->isOf(Inbox::class)
            ? Project::query()->withAssignment($home->id)->option()->filter($this->mayRun($actor, ?))
            : new None();
        $projects = Project::query()->whereIn('actor_id', $owners)->newestNumberFirst()->limit(100)->get();
        $choices = [];

        foreach ($current as $project) {
            $choices[$project->id] = self::choice($project);
        }

        foreach ($projects as $project) {
            if ($this->mayRun($actor, $project)) {
                $choices[$project->id] = self::choice($project);
            }
        }

        return array_values($choices);
    }

    #[Override]
    public function run(Actor $actor, RecordReference $target, string $command): CheckResultData
    {
        $project = Project::findById($target->id)->filter($this->mayRun($actor, ?))
            ->getOrThrow(new AuthorizationException());
        $project = $project->holdingProject();
        $bounded = 'exec timeout --kill-after=2s '.self::SECONDS.'s sh -c '.escapeshellarg($command);

        try {
            if ($project->isLinked()) {
                return $this->onMachine($actor, $project, $bounded);
            }

            return $this->inContainer($project, $bounded);
        } catch (ConnectionException) {
            return self::waiting();
        } catch (ProjectRefused) {
            return self::missingFolder();
        } catch (RequestException $failure) {
            report($failure);

            return new CheckResultData(CheckStatus::CouldNotRun, reason: __('automation.check.reason.cannot_start'));
        }
    }

    /** The project and the project that owns its folder must both allow the command. */
    private function mayRun(Actor $actor, Project $project): bool
    {
        return $this->policy->update($actor, $project) && $this->policy->update($actor, $project->holdingProject());
    }

    /** The project as a check target. */
    private static function choice(Project $project): CreationOptionData
    {
        $target = RecordReference::to(Project::class, $project->id);

        return new CreationOptionData($target->toText(), $project->name, new None());
    }

    /** Enqueues work on the linked machine and follows it until it ends or the machine drops out. */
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
            for ($round = 0; $round < (self::SECONDS + 12) * 4; $round++) {
                foreach ($this->queue->find($key, $id) as $work) {
                    if ($work->folderMissing) {
                        return self::missingFolder();
                    }

                    if ($work->isOver()) {
                        $output = $this->queue->outputOf($id)->getOrElse('');

                        return $work->exitCode->map(self::completed(?, $output))->getOrCall(self::waiting(...));
                    }
                }

                Sleep::for(250)->milliseconds();
            }
        } finally {
            $this->queue->stop($key, $id);
        }

        return self::waiting();
    }

    /** Runs in a temporary container with the project's current source mounted. */
    private function inContainer(Project $project, string $command): CheckResultData
    {
        $storage = $project->checkoutSource();

        if ($storage->type->is(StorageType::Volume)) {
            $found = $this->docker->inspectVolume($storage->location);

            if ($found->filter($storage->isHeldBy(...))->isEmpty()) {
                return self::missingFolder();
            }
        }

        $folder = ProjectFolderSource::FOLDER;
        $mount = $this->sources->sourceOf($storage->asResource())->mountAt($folder, false);
        $name = 'journal-check-'.Str::lower((string) Str::ulid());
        $image = new DockerImage(self::IMAGE, base_path('domain/Projects/resources/terminal/folder-work/Dockerfile'));
        $this->docker->buildImage($image);

        $environment = new EnvironmentVariableBag();
        $start = new ContainerStart(
            image: self::IMAGE,
            name: $name,
            command: ['sh', '-c', $command],
            environment: $environment->with('HOME', '/tmp'),
            mounts: [$mount, Mount::mask("{$folder}/.journal")],
            workingFolder: new Some($folder),
        );
        $limit = ContainerLimit::of(2, 4);
        $start = $start->isolatedWithin($limit);
        $output = '';
        $receive = static function (string $chunk) use (&$output): void {
            $output = substr($output.$chunk, -16000);
        };
        $code = $this->containers->probeImage($start, self::SECONDS + 5, $receive);

        return $code->map(self::completed(?, $output))->getOrCall(static fn (): CheckResultData => CheckResultData::timedOut($output));
    }

    /** How the bounded shell ended. */
    private static function completed(int $code, string $output): CheckResultData
    {
        return $code === 124 ? CheckResultData::timedOut($output) : CheckResultData::exited($code, $output);
    }

    /** The folder is temporarily unreachable. */
    private static function waiting(): CheckResultData
    {
        return new CheckResultData(CheckStatus::Waiting);
    }

    /** A reachable machine has lost or replaced the folder. */
    private static function missingFolder(): CheckResultData
    {
        return new CheckResultData(CheckStatus::CouldNotRun, reason: __('automation.check.reason.folder_missing'));
    }
}
