<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Requests;

use App\Http\Requests\RecordRequest;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectCheckout;
use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * The request of a page about one project.
 */
#[Scoped]
class ProjectRequest extends RecordRequest
{
    /**
     * The project the address names; not found when it does not exist.
     */
    #[Override]
    public function record(): Project|ProjectCheckout
    {
        return $this->project();
    }

    /**
     * The project the route names.
     */
    public function project(): Project
    {
        return once(fn (): Project => Project::query()->findOrFail($this->recordId()));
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
