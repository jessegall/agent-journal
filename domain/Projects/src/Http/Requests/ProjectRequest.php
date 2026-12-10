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
    protected const string PARAMETER = 'project';

    /**
     * The project the address names; not found when it does not exist.
     */
    public function project(): Project
    {
        return $this->store(ProjectsStore::class)->findOrFail($this->recordId());
    }
}
