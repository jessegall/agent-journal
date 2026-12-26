<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Controllers;

use Domain\Projects\Http\Requests\FolderWorkEndRequest;
use Domain\Projects\Support\FolderWorkQueue;
use Illuminate\Http\Response;

/**
 * Keeps how a command on the machine ended.
 */
final readonly class EndFolderWorkController
{
    public function __construct(private FolderWorkQueue $queue) {}

    /**
     * No content, once the end is kept.
     */
    public function __invoke(FolderWorkEndRequest $request, string $work): Response
    {
        $this->queue->end(
            $request->keyDigest(),
            $work,
            $request->integer('exitCode'),
            $request->boolean('folderMissing'),
            $request->boolean('isGitTamed'),
        );

        return new Response(status: Response::HTTP_NO_CONTENT);
    }
}
