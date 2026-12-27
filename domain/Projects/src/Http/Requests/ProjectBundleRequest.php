<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Requests;

use App\Http\Middleware\ActAsDriverRun;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectBundle;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A signed request to exchange a branch, addressed within its own project.
 */
#[Scoped]
abstract class ProjectBundleRequest extends FormRequest
{
    /**
     * The bundle read by its assigned run at this end of the transfer.
     */
    final public function bundle(): ProjectBundle
    {
        $run = ActAsDriverRun::runOf($this);
        $projects = Project::query()->whereKey($this->route('project'));
        $bundle = ProjectBundle::queryUnder($projects)->whereKey($this->route('bundle'))->firstOrFail();

        abort_unless($this->isAssigned($bundle, $run->id), 404);

        return $bundle;
    }

    /**
     * Whether this end of the transfer is assigned to the signed run.
     */
    abstract protected function isAssigned(ProjectBundle $bundle, string $runId): bool;
}
