<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Controllers;

use Domain\Projects\Http\Requests\FolderWorkOutputRequest;
use Domain\Projects\Support\FolderWorkQueue;
use Illuminate\Http\Response;

/**
 * Keeps what a command printed on the machine so far.
 */
final readonly class KeepFolderWorkOutputController
{
    public function __construct(private FolderWorkQueue $queue) {}

    /**
     * No content while the command goes on; gone once it has to end.
     */
    public function __invoke(FolderWorkOutputRequest $request, string $work): Response
    {
        $shouldContinue = $this->queue->keepOutput($request->keyDigest(), $work, $request->getContent());
        $status = $shouldContinue ? Response::HTTP_NO_CONTENT : Response::HTTP_GONE;

        return new Response(status: $status);
    }
}
