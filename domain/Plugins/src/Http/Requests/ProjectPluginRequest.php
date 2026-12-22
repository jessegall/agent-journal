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
use Override;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The request of a page or an action about a plugin on one project.
 */
final class ProjectPluginRequest extends RecordRequest
{
    /**
     * The project's choice of the plugin, or a new one that is off while the project has none; not found when the
     * plugin or the project does not exist.
     */
    #[Override]
    public function record(): ProjectPlugin
    {
        return once(function (): ProjectPlugin {
            $plugin = $this->plugin();
            $project = $this->project();

            return $plugin->projectPlugins()->where('project_id', $project->id)->option()
                ->getOrCall(static fn (): ProjectPlugin => ProjectPlugin::chosenFor($plugin, $project->id));
        });
    }

    /**
     * The plugin the address names, read once for the visit.
     */
    public function plugin(): Plugin
    {
        return once(fn (): Plugin => Plugin::query()
            ->with('releases')
            ->findOrFail((string) $this->route('plugin')));
    }

    /**
     * The project the address names with its open checkouts, read once for the visit.
     */
    public function project(): ProjectContract
    {
        $filters = ProjectFilters::all()->only($this->recordId())->withOpenCheckouts();

        return once(fn (): ProjectContract => Option::fromValue(
            $this->makeApi(ProjectsApi::class)->findMany($filters)->first(),
        )->getOrCall(static fn (): never => throw new NotFoundHttpException()));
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

        return $this->plugin()->releases()->findOrFail((string) $this->route('release'));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function routeParameter(): string
    {
        return 'project';
    }
}
