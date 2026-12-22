<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Requests;

use App\Http\Requests\RecordRequest;
use Domain\Projects\Models\Project;
use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * The request of a page about one project.
 */
#[Scoped]
final class ProjectRequest extends RecordRequest
{
    /**
     * The project the address names; not found when it does not exist.
     */
    #[Override]
    public function record(): Project
    {
        return Project::query()->findOrFail($this->recordId());
    }

    /**
     * The route value that holds the project's id.
     */
    #[Override]
    protected function routeParameter(): string
    {
        return 'project';
    }
}
