<?php

declare(strict_types=1);

namespace Domain\Plugins\Http\Requests;

use Domain\Plugins\Http\Requests\Concerns\ReadsSendingProcess;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginCheckRun;
use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * The files of a linked folder for one check run, as the request's body. Its login is the id of the process that sends
 * them and that process's own key.
 */
#[Scoped]
final class ReceiveFolderFilesRequest extends PluginRequest
{
    use ReadsSendingProcess;

    /**
     * The run of the plugin the address names; not found when the plugin has no such run.
     */
    #[Override]
    public function record(): PluginCheckRun
    {
        return once(function (): PluginCheckRun {
            $plugin = Plugin::query()->findOrFail((string) $this->route('plugin'));

            return $plugin->getCheckRun($this->recordId());
        });
    }

    /**
     * The id of the process that sends the files; refused unless it runs now with the key.
     */
    public function processId(): string
    {
        return $this->sendingProcessId();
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
