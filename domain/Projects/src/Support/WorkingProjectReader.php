<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Options\Option;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use Closure;
use Domain\Projects\Contracts;
use Domain\Projects\Contracts\WorkingProjectSource;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectCheckout;
use Override;

/**
 * Finds the project an agent works in now.
 */
final readonly class WorkingProjectReader implements Contracts\WorkingProjectReader
{
    public function __construct(private Journal $journal, private DriverRunStore $runs) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function projectOf(string $actorId): Option
    {
        return $this->elsewhere(static fn (WorkingProjectSource $source): Option => $source->projectIdOf($actorId))
            ->orElse($this->projectOfRunOf($actorId))
            ->orElse($this->linkedProjectOf($actorId))
            ->flatMap(self::holdingIdOf(...));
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
        $ids = array_map(static fn (WorkingProjectSource $source): array => [...$asked($source)], $sources);

        return Option::fromArraysValue(array_merge(...$ids), 0);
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
     * The project of the folder the agent's run has open; none for one that is still prepared or failed.
     *
     * @param  string  $actorId
     * @return Option<string>
     */
    private function projectOfRunOf(string $actorId): Option
    {
        return $this->runs->findFirst(DriverRunFilters::byActors($actorId)->open())
            ->flatMap(static fn (DriverRunContract $run): Option => ProjectCheckout::query()->forRun($run)->option())
            ->map(static fn (ProjectCheckout $checkout): string => $checkout->project_id);
    }

    /**
     * The project of the linked folder the agent may work in.
     *
     * @param  string  $actorId
     * @return Option<string>
     */
    private function linkedProjectOf(string $actorId): Option
    {
        return Project::query()->withFolderAgent($actorId)->newestNumberFirst()->option()
            ->map(static fn (Project $project): string => $project->id);
    }
}
