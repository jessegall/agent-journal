<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Plugins\Dto\WorkingPlace;
use Domain\Plugins\Exceptions\PluginRefused;
use Domain\Projects\Contracts\ProjectContract;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Projects\Contracts\WorkingProjectReader;
use Domain\Projects\ProjectFilters;

/**
 * Finds where an agent works on a project now, and whether a place is one of the project's own.
 */
final readonly class WorkingPlaceReader
{
    public function __construct(private WorkingProjectReader $working, private ProjectsApi $projects) {}

    /**
     * Where the agent works now; none while it works in no project, or in a copy no checkout stands for.
     *
     * @param  string  $actorId
     * @return Option<WorkingPlace>
     */
    public function placeOf(string $actorId): Option
    {
        $checkoutId = $this->working->checkoutOf($actorId);

        if ($checkoutId->isEmpty() && ! $this->working->isInLinkedFolder($actorId)) {
            return new None();
        }

        return $this->working->projectOf($actorId)
            ->map(static fn (string $projectId): WorkingPlace => new WorkingPlace($projectId, $checkoutId));
    }

    /**
     * Refuses a checkout of another project, and the linked folder of a project that is linked to none.
     */
    public function assertOwn(WorkingPlace $place): void
    {
        $isOwn = $place->checkoutId
            ->map(fn (string $checkoutId): bool => $this->holdsCheckout($place->projectId, $checkoutId))
            ->getOrCall(fn (): bool => $this->isLinked($place->projectId));

        if (! $isOwn) {
            throw PluginRefused::checkoutElsewhere();
        }
    }

    /**
     * Whether the checkout is one of the project's.
     */
    private function holdsCheckout(string $projectId, string $checkoutId): bool
    {
        return $this->projects->findMany(ProjectFilters::holdingCheckout($checkoutId)->only($projectId))->isNotEmpty();
    }

    /**
     * Whether the project is linked to a folder on a computer.
     */
    private function isLinked(string $projectId): bool
    {
        return $this->projects->findMany(ProjectFilters::all()->only($projectId)->withConnection())
            ->contains(static fn (ProjectContract $project): bool => $project->linkedFolder()->isDefined());
    }
}
