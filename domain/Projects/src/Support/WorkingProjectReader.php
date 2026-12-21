<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Options\Option;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\Models\DriverRun;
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
        return $this->projectElsewhereOf($actorId)
            ->orElse($this->projectOfRunOf($actorId))
            ->orElse($this->linkedProjectOf($actorId))
            ->flatMap(static fn (string $id): Option => Project::query()->whereKey($id)->option())
            ->map(static fn (Project $project): string => $project->holdingProject()->id);
    }

    /**
     * The project another part of the journal knows the agent works in.
     *
     * @param  string  $actorId
     * @return Option<string>
     */
    private function projectElsewhereOf(string $actorId): Option
    {
        $sources = $this->journal->extensions()->implementing(WorkingProjectSource::class)->make();
        $ids = array_map(static fn (WorkingProjectSource $source): array => [...$source->projectIdOf($actorId)], $sources);

        return Option::fromArraysValue(array_merge(...$ids), 0);
    }

    /**
     * The project of the folder the agent's run has open; none for one that is still prepared or failed.
     *
     * @param  string  $actorId
     * @return Option<string>
     */
    private function projectOfRunOf(string $actorId): Option
    {
        return $this->runs->openRunOfActor($actorId)
            ->flatMap(static fn (DriverRun $run): Option => ProjectCheckout::query()->forRun($run)->option())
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
