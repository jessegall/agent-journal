<?php

declare(strict_types=1);

namespace Domain\Plugins\Models\Concerns;

use Domain\Plugins\Dto\WorkingPlace;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

/**
 * A record of work in one place of a project: a checkout of it, or the folder on a computer it is linked to.
 */
trait WorksInPlace
{
    // ----------[ Scopes ]----------

    /**
     * Keeps the records of the place.
     *
     * @param  Builder<static>  $query
     * @param  WorkingPlace  $place
     */
    #[Scope]
    protected function forPlace(Builder $query, WorkingPlace $place): void
    {
        $query->where('project_id', $place->projectId)->where('checkout_id', $place->checkoutId->getOrElse(null));
    }

    // ----------[ Getters ]----------

    /**
     * The place the record is about.
     */
    public function place(): WorkingPlace
    {
        return new WorkingPlace($this->project_id, $this->checkout_id);
    }
}
