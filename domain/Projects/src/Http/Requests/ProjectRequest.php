<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Requests;

use App\Http\Requests\RecordRequest;
use Domain\Projects\Models\Project;
use Domain\Projects\ProjectsStore;

/**
 * The request of a page about one project.
 */
final class ProjectRequest extends RecordRequest
{
    /**
     * The project the address names; not found when it does not exist.
     */
    public function record(): Project
    {
        return $this->makeStore(ProjectsStore::class)->findOrFail($this->recordId());
    }

    /**
     * The route value that holds the project's id.
     */
    protected function routeParameter(): string
    {
        return 'project';
    }
}
