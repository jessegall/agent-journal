<?php

declare(strict_types=1);

namespace Domain\Plugins\Http\Controllers;

use Domain\Plugins\Enums\MissingToolAnswer;
use Domain\Plugins\Exceptions\FolderFilesRefused;
use Domain\Plugins\Http\Requests\ReceiveCopyFilesRequest;
use Domain\Plugins\Jobs\RunCopiedTool;
use Domain\Plugins\Support\CopyCallEnder;
use Domain\Plugins\Support\CopyRequests;
use Domain\Plugins\Support\ReceivedFileDisk;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Http\Response;

/**
 * Takes the files of an agent's copy a machine sends, and has the tool that reads them run.
 */
final readonly class ReceiveCopyFilesController
{
    public function __construct(
        private CopyRequests $requests,
        private ReceivedFileDisk $received,
        private CopyCallEnder $calls,
        private Dispatcher $jobs,
    ) {}

    /**
     * No content once the files are kept.
     */
    public function __invoke(ReceiveCopyFilesRequest $request): Response
    {
        $processId = $request->processId();

        if (! $this->requests->isAwaited($processId)) {
            throw FolderFilesRefused::notRequested();
        }

        if (! $this->received->keep($processId, $request->getContent(true))) {
            $this->calls->endWithout($processId, MissingToolAnswer::TooLarge);

            throw FolderFilesRefused::tooLarge();
        }

        $this->jobs->dispatch(new RunCopiedTool($processId));

        return new Response(status: Response::HTTP_NO_CONTENT);
    }
}
