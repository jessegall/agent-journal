<?php

declare(strict_types=1);

namespace Domain\Plugins\Http\Requests\Concerns;

use App\Engine\Shell\Contracts\ShellSegmentReader;
use Domain\Plugins\Exceptions\FolderFilesRefused;

/**
 * Reads the process that sends files, whose id and own key are the login of the request.
 */
trait ReadsSendingProcess
{
    /**
     * The id of the sending process; refused unless it runs now with the key.
     */
    private function sendingProcessId(): string
    {
        $processId = (string) $this->getUser();
        $token = (string) $this->getPassword();

        if ($this->makeApi(ShellSegmentReader::class)->actorWithProcessToken($processId, $token)->isEmpty()) {
            throw FolderFilesRefused::unknownKey();
        }

        return $processId;
    }
}
