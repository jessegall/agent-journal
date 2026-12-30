<?php

declare(strict_types=1);

namespace Domain\Plugins\Http\Requests;

use App\Engine\Shell\Contracts\ShellSegmentReader;
use Domain\Plugins\Exceptions\FolderFilesRefused;
use Illuminate\Container\Attributes\Scoped;

/**
 * The files of an agent's copy, as the request's body. Its login is the id of the process that sends them and that
 * process's own key.
 */
#[Scoped]
final class ReceiveCopyFilesRequest extends PluginRequest
{
    /**
     * The id of the process that sends the files; refused unless it runs now with the key and the address names it.
     */
    public function processId(): string
    {
        $processId = (string) $this->getUser();

        $sender = $this->makeApi(ShellSegmentReader::class)
            ->actorWithProcessToken($processId, (string) $this->getPassword());

        if ($sender->isEmpty() || $processId !== (string) $this->route('copy')) {
            throw FolderFilesRefused::unknownKey();
        }

        return $processId;
    }
}
