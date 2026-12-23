<?php

declare(strict_types=1);

namespace Domain\Plugins\Http\Requests;

use App\Engine\Shell\Contracts\ShellSegmentReader;
use App\Http\Requests\RecordRequest;
use Domain\Plugins\Exceptions\FolderFilesRefused;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginCheckRun;
use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * The files of a linked folder for one check run, as the request's body. Its login is the id of the process that sends
 * them and that process's own key.
 */
#[Scoped]
final class ReceiveFolderFilesRequest extends RecordRequest
{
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
        $processId = (string) $this->getUser();

        $sender = $this->makeApi(ShellSegmentReader::class)
            ->actorWithProcessToken($processId, (string) $this->getPassword());

        if ($sender->isEmpty()) {
            throw FolderFilesRefused::unknownKey();
        }

        return $processId;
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
