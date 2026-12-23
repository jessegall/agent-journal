<?php

declare(strict_types=1);

namespace Domain\Plugins\Http\Requests;

use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginCheckRun;
use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * The request of a page or an action about one check run of a plugin.
 */
#[Scoped]
class PluginCheckRunRequest extends PluginRequest
{
    /**
     * The run of the plugin the address names, read once for the visit; not found when the plugin has no such run.
     */
    #[Override]
    public function record(): PluginCheckRun
    {
        return once(fn (): PluginCheckRun => $this->plugin()->getCheckRun($this->recordId()));
    }

    /**
     * The plugin the address names, read once for the visit.
     */
    #[Override]
    public function plugin(): Plugin
    {
        return once(fn (): Plugin => Plugin::query()->findOrFail((string) $this->route('plugin')));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function routeParameter(): string
    {
        return 'run';
    }
}
