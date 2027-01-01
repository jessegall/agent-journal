<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\Contracts\OpenRunReader;
use App\Engine\Sessions\DriverRunFilters;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\States\Contracts\CurrentWalk;
use Closure;
use Domain\Projects\Contracts;
use Domain\Projects\Contracts\WorkingProjectSource;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectCheckout;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Override;

/**
 * Finds the project an agent works in now.
 */
#[Scoped]
final readonly class WorkingProjectReader implements Contracts\WorkingProjectReader
{
    public function __construct(
        private Journal $journal,
        private OpenRunReader $runs,
        private CurrentWalk $walk,
        private DriverRunStore $store,
        private FolderAgentReader $folderAgents,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function projectOf(string $actorId): Option
    {
        return $this->walk->remember("working-project:{$actorId}", fn (): Option => $this->readProjectOf($actorId));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function projectsOf(array $actorIds): array
    {
        $found = [];
        $sources = $this->journal->extensions()->implementing(WorkingProjectSource::class)->make();

        foreach ($sources as $source) {
            $left = self::leftOf($actorIds, $found);
            $found += $this->projectsOfLeft($left, $source);
        }

        $open = $this->openRunsOf(self::leftOf($actorIds, $found));
        $found += self::projectsOfOpenRuns($open);
        $found += self::linkedProjectsOf(self::leftOf($actorIds, $found));
        $withoutOpenRun = self::leftOf($actorIds, $found + $open->all());
        $found += $this->projectsOfEndedTurns($withoutOpenRun);

        return self::holdingIdsOf($found);
    }

    /**
     * The id of the project the agent works in, as it stands now.
     *
     * @param  string  $actorId
     * @return Option<string>
     */
    private function readProjectOf(string $actorId): Option
    {
        $found = $this->elsewhere(static fn (WorkingProjectSource $source): Option => $source->projectIdOf($actorId));

        if ($found->isDefined()) {
            return $found->flatMap(self::holdingIdOf(...));
        }

        $open = $this->runs->openRunOf($actorId);
        $found = $open->flatMap(self::readyProjectOf(...));

        if ($found->isEmpty()) {
            $found = $this->linkedProjectOf($actorId);
        }

        if ($found->isEmpty() && $open->isEmpty()) {
            $filters = DriverRunFilters::newestOfActors([$actorId]);

            $found = $this->store->findFirst($filters)->filter(self::isEndedContainerTurn(...))
                ->flatMap(self::readyProjectOf(...));
        }

        return $found->flatMap(self::holdingIdOf(...));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function checkoutOf(string $actorId): Option
    {
        return ProjectCheckout::query()
            ->activeOf($actorId)
            ->option()
            ->map(static fn (ProjectCheckout $checkout): string => $checkout->id);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isInLinkedFolder(string $actorId): bool
    {
        return $this->isElsewhereInLinkedFolder($actorId) || $this->linkedProjectOf($actorId)->isDefined();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function projectOfRun(DriverRunContract $run): Option
    {
        return $this->elsewhere(static fn (WorkingProjectSource $source): Option => $source->projectIdOfRun($run))
            ->orElse(self::checkoutProjectOf($run))
            ->flatMap(self::holdingIdOf(...));
    }

    /**
     * Those of the actors nothing was found for yet.
     *
     * @param  list<string>  $actorIds
     * @param  array<string, string|DriverRunContract>  $found
     * @return list<string>
     */
    private static function leftOf(array $actorIds, array $found): array
    {
        return array_values(array_diff($actorIds, array_keys($found)));
    }

    /**
     * The newest open run of each actor that has one.
     *
     * @param  list<string>  $actorIds
     * @return Collection<string, DriverRunContract>
     */
    private function openRunsOf(array $actorIds): Collection
    {
        if ($actorIds === []) {
            return new Collection();
        }

        $filters = DriverRunFilters::byActors($actorIds)->open()->withMachineRun();

        return $this->store->findMany($filters)->unique('actorId')->keyBy('actorId');
    }

    /**
     * The project of each open run whose mounted checkout is still ready.
     *
     * @param  Collection<string, DriverRunContract>  $runs
     * @return array<string, string>
     */
    private static function projectsOfOpenRuns(Collection $runs): array
    {
        if ($runs->isEmpty()) {
            return [];
        }

        $checkouts = ProjectCheckout::query()->forRuns($runs->values()->all())->get()->keyBy('id');
        $projects = [];

        foreach ($runs as $run) {
            foreach ($run->folderKey as $folderKey) {
                $checkout = $checkouts->get(Str::before($folderKey, ProjectCheckout::GENERATION_MARK));

                if ($checkout !== null) {
                    $projects[$run->actorId] = $checkout->project_id;
                }
            }
        }

        return $projects;
    }

    /**
     * The project of each actor whose last container turn still has its mounted folder.
     *
     * @param  list<string>  $actorIds
     * @return array<string, string>
     */
    private function projectsOfEndedTurns(array $actorIds): array
    {
        if ($actorIds === []) {
            return [];
        }

        $filters = DriverRunFilters::newestOfActors($actorIds);
        $runs = $this->store->findMany($filters)->filter(self::isEndedContainerTurn(...));
        $projectsByMount = ProjectCheckout::projectIdsByMountOf($runs->values()->all());
        $projects = [];

        foreach ($runs as $run) {
            $project = $run->folderKey->flatMap(Option::fromArraysValue($projectsByMount, ?));

            foreach ($project as $id) {
                $projects[$run->actorId] = $id;
            }
        }

        return $projects;
    }

    /**
     * The project of the linked folder each agent may work in, by its actor.
     *
     * @param  list<string>  $actorIds
     * @return array<string, string>
     */
    private static function linkedProjectsOf(array $actorIds): array
    {
        if ($actorIds === []) {
            return [];
        }

        $projects = Project::query()->withFolderAgents($actorIds)->newestNumberFirst()->with('folderAgents')->get();
        $linked = [];

        foreach ($projects as $project) {
            foreach ($project->folderAgents->whereIn('actor_id', $actorIds) as $agent) {
                $linked[$agent->actor_id] ??= $project->id;
            }
        }

        return $linked;
    }

    /**
     * Each project in place of the one that holds its folder; an agent of a project that is gone is left out.
     *
     * @param  array<string, string>  $projectIds  by the agent's actor id
     * @return array<string, string>
     */
    private static function holdingIdsOf(array $projectIds): array
    {
        if ($projectIds === []) {
            return [];
        }

        $projects = Project::query()->with('joinedProject')->findMany(array_values(array_unique($projectIds)))
            ->keyBy('id');

        $holding = [];

        foreach ($projectIds as $actorId => $projectId) {
            $project = $projects->get($projectId);

            if ($project !== null) {
                $holding[$actorId] = $project->holdingProject()->id;
            }
        }

        return $holding;
    }

    /**
     * The project of the folder the run mounted, also when that is gone.
     *
     * @param  DriverRunContract  $run
     * @return Option<string>
     */
    private static function checkoutProjectOf(DriverRunContract $run): Option
    {
        return ProjectCheckout::query()->mountedBy($run)->option()
            ->map(static fn (ProjectCheckout $checkout): string => $checkout->project_id);
    }

    /**
     * The id of the project, or of the one that holds its folder; none when it is gone.
     *
     * @param  string  $projectId
     * @return Option<string>
     */
    private static function holdingIdOf(string $projectId): Option
    {
        return Project::findById($projectId)
            ->map(static fn (Project $project): string => $project->holdingProject()->id);
    }

    /**
     * The project another part of the journal has the agent in.
     *
     * @param  Closure(WorkingProjectSource): Option<string>  $asked
     * @return Option<string>
     */
    private function elsewhere(Closure $asked): Option
    {
        $sources = $this->journal->extensions()->implementing(WorkingProjectSource::class)->make();

        foreach ($sources as $source) {
            foreach ($asked($source) as $projectId) {
                return new Some($projectId);
            }
        }

        return new None();
    }

    /**
     * Whether another part of the journal reports that the agent works in the folder its project is linked to.
     */
    private function isElsewhereInLinkedFolder(string $actorId): bool
    {
        $sources = $this->journal->extensions()->implementing(WorkingProjectSource::class)->make();

        return array_any(
            $sources,
            static fn (WorkingProjectSource $source): bool => $source->isInLinkedFolder($actorId),
        );
    }

    /**
     * The project of the run's mounted folder while that copy is ready.
     *
     * @param  DriverRunContract  $run
     * @return Option<string>
     */
    private static function readyProjectOf(DriverRunContract $run): Option
    {
        return ProjectCheckout::findMountedFor($run)
            ->map(static fn (ProjectCheckout $checkout): string => $checkout->project_id);
    }

    /**
     * Whether an ended run was a container turn that mounted a project checkout.
     */
    private static function isEndedContainerTurn(DriverRunContract $run): bool
    {
        return $run->isEnded
            && $run->type->is(DriverRunType::Turn)
            && $run->worksInAgentContainer()
            && $run->folderKey->filter(str_contains(?, ProjectCheckout::GENERATION_MARK))->isDefined();
    }

    /**
     * The project of the linked folder the agent may work in.
     *
     * @param  string  $actorId
     * @return Option<string>
     */
    private function linkedProjectOf(string $actorId): Option
    {
        if ($this->folderAgents->findOfActor($actorId)->isEmpty()) {
            return new None();
        }

        return Project::query()->withFolderAgent($actorId)->newestNumberFirst()->option()
            ->map(static fn (Project $project): string => $project->id);
    }

    /**
     * The projects of the actors not found yet.
     *
     * @param  list<string>  $left
     * @param  WorkingProjectSource  $source
     * @return array<string, string>
     */
    private function projectsOfLeft(array $left, WorkingProjectSource $source): array
    {
        if ($left === []) {
            return [];
        }

        return $source->projectIdsOf($left);
    }
}
