<?php

declare(strict_types=1);

namespace App\Http\Controllers\Hooks;

use App\Http\Requests\FileChangeAccessRequest;
use Illuminate\Http\Response;

/**
 * Lets the key of a run in, so the program of the file edits reads no report of a stranger.
 */
final readonly class FileChangeAccessController
{
    /**
     * An empty response for a key the middleware let through.
     */
    public function __invoke(FileChangeAccessRequest $request): Response
    {
        return new Response(status: Response::HTTP_NO_CONTENT);
    }
}
