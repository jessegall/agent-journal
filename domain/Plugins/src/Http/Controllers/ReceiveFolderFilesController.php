<?php

declare(strict_types=1);

namespace Domain\Plugins\Http\Controllers;

use Domain\Plugins\Http\Requests\ReceiveFolderFilesRequest;
use Domain\Plugins\Support\FolderFilesReceiver;
use Illuminate\Http\Response;

/**
 * Takes the files of a linked folder a computer was asked for by a check run.
 */
final readonly class ReceiveFolderFilesController
{
    public function __construct(private FolderFilesReceiver $receiver) {}

    /**
     * No content once the files are kept.
     */
    public function __invoke(ReceiveFolderFilesRequest $request): Response
    {
        $processId = $request->processId();

        $this->receiver->receive($request->record(), $processId, $request->getContent(true));

        return new Response(status: Response::HTTP_NO_CONTENT);
    }
}
