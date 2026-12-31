<?php

declare(strict_types=1);

namespace Domain\Plugins\Http\Requests;

use Domain\Plugins\Exceptions\FolderFilesRefused;
use Domain\Plugins\Http\Requests\Concerns\ReadsSendingProcess;
use Illuminate\Container\Attributes\Scoped;

/**
 * The files of an agent's copy, as the request's body. Its login is the id of the process that sends them and that
 * process's own key.
 */
#[Scoped]
final class ReceiveCopyFilesRequest extends PluginRequest
{
    use ReadsSendingProcess;

    /**
     * The id of the process that sends the files; refused unless it runs now with the key and the address names it.
     */
    public function processId(): string
    {
        $processId = $this->sendingProcessId();

        if ($processId !== (string) $this->route('copy')) {
            throw FolderFilesRefused::unknownKey();
        }

        return $processId;
    }
}
