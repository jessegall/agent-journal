<?php

declare(strict_types=1);

namespace Domain\Plugins\Http\Requests;

use App\Engine\Records\RecordReference;
use App\Http\Requests\RecordRequest;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginCheckRun;
use Domain\Plugins\Models\PluginRelease;
use Domain\Plugins\Models\ProjectPlugin;
use Illuminate\Container\Attributes\Scoped;
use Override;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The request of a page or an action about one plugin, or about one of its releases.
 */
#[Scoped]
class PluginRequest extends RecordRequest
{
    /**
     * The plugin the address names, read once for the visit; not found when it does not exist.
     */
    #[Override]
    public function record(): Plugin|PluginCheckRun|ProjectPlugin
    {
        return $this->plugin();
    }

    /**
     * The plugin selected by the address, read once for the visit.
     */
    public function plugin(): Plugin
    {
        $plugin = (string) $this->route('plugin', $this->route('record'));

        return once(fn (): Plugin => Plugin::query()->findOrFail($plugin));
    }

    /**
     * The plugin the address names as the record whose changes alone reload what a page shows of it.
     */
    final public function place(): RecordReference
    {
        return RecordReference::to(Plugin::class, (string) $this->route('plugin'));
    }

    /**
     * The release of the plugin the address names; not found when the plugin has no such release.
     */
    public function release(): PluginRelease
    {
        $releaseId = (string) $this->route('release');

        return once(fn (): PluginRelease => $this->plugin()->getRelease($releaseId));
    }

    /**
     * The id of the project the address names; not found when the plugin was never on for it.
     */
    public function chosenProjectId(): string
    {
        return $this->plugin()->projectPlugins()->forProject((string) $this->route('project'))->option()
            ->getOrCall(static fn (): never => throw new NotFoundHttpException())
            ->project_id;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function routeParameter(): string
    {
        return 'plugin';
    }
}
