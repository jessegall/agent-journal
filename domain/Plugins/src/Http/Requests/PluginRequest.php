<?php

declare(strict_types=1);

namespace Domain\Plugins\Http\Requests;

use App\Http\Requests\RecordRequest;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginRelease;
use Illuminate\Container\Attributes\Scoped;
use Override;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The request of a page or an action about one plugin, or about one of its releases.
 */
#[Scoped]
final class PluginRequest extends RecordRequest
{
    /**
     * The plugin the address names, read once for the visit; not found when it does not exist.
     */
    #[Override]
    public function record(): Plugin
    {
        return once(fn (): Plugin => Plugin::query()->findOrFail($this->recordId()));
    }

    /**
     * The release of the plugin the address names; not found when the plugin has no such release.
     */
    public function release(): PluginRelease
    {
        $releaseId = (string) $this->route('release');

        return once(fn (): PluginRelease => $this->record()->getRelease($releaseId));
    }

    /**
     * The id of the project the address names; not found when the plugin was never on for it.
     */
    public function chosenProjectId(): string
    {
        return $this->record()->projectPlugins()->forProject((string) $this->route('project'))->option()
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
