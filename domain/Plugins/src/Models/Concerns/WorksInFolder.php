<?php

declare(strict_types=1);

namespace Domain\Plugins\Models\Concerns;

use Domain\Plugins\Dto\WorkingFolder;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

/**
 * A record of work in one folder of a project: a checkout of it, or the folder on a machine it is linked to.
 */
trait WorksInFolder
{
    /**
     * Keeps the records of the folder.
     *
     * @param  Builder<static>  $query
     * @param  WorkingFolder  $workingFolder
     */
    #[Scope]
    protected function forWorkingFolder(Builder $query, WorkingFolder $workingFolder): void
    {
        $query->where('project_id', $workingFolder->projectId)
            ->where('checkout_id', $workingFolder->checkoutId->getOrElse(null));
    }

    /**
     * The folder the record is about.
     */
    public function workingFolder(): WorkingFolder
    {
        return new WorkingFolder($this->project_id, $this->checkout_id);
    }
}
