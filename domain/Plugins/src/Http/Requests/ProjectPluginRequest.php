<?php

declare(strict_types=1);

namespace Domain\Plugins\Http\Requests;

use App\Engine\Options\Option;
use App\Http\Requests\RecordRequest;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginRelease;
use Domain\Plugins\Models\ProjectPlugin;
use Domain\Projects\Contracts\ProjectContract;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Projects\ProjectFilters;
use Illuminate\Container\Attributes\Scoped;
use Override;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The request of a page or an action about a plugin on one project.
 */
#[Scoped]
final class ProjectPluginRequest extends RecordRequest
{
    /**
     * The project's choice of the plugin, or a new one that is off while the project has none; not found when the
     * plugin or the project does not exist.
     */
    #[Override]
    public function record(): ProjectPlugin
    {
        return once($this->findChoice(...));
    }

    /**
     * The plugin the address names, read once for the visit.
     */
    public function plugin(): Plugin
    {
        return once(fn (): Plugin => Plugin::query()->findOrFail((string) $this->route('plugin')));
    }

    /**
     * The project the address names with the folders it can work in, read once for the visit.
     */
    public function project(): ProjectContract
    {
        return once($this->findProject(...));
    }

    /**
     * The release of the plugin the address names, to move the project to; not found when the plugin has no such
     * release or was never on for the project.
     */
    public function candidate(): PluginRelease
    {
        if (! $this->record()->exists) {
            throw new NotFoundHttpException();
        }

        return $this->plugin()->getRelease((string) $this->route('release'));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function routeParameter(): string
    {
        return 'project';
    }

    /**
     * The choice of the project as it is stored, or a new one.
     */
    private function findChoice(): ProjectPlugin
    {
        $plugin = $this->plugin();
        $projectId = $this->project()->id;

        return $plugin->projectPlugins()->forProject($projectId)->option()
            ->getOrElse(ProjectPlugin::chosenFor($plugin, $projectId));
    }

    /**
     * The project with the folders it can work in; not found when it does not exist.
     */
    private function findProject(): ProjectContract
    {
        $filters = ProjectFilters::all()->only($this->recordId())
            ->withOpenCheckouts()
            ->withConnection();

        $project = $this->makeApi(ProjectsApi::class)->findMany($filters)->first();

        return Option::fromValue($project)
            ->getOrCall(static fn (): never => throw new NotFoundHttpException());
    }
}
