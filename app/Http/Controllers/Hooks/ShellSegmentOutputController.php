<?php

declare(strict_types=1);

namespace App\Http\Controllers\Hooks;

use App\Drivers\Contracts\TerminalProcessQueue;
use App\Engine\Shell\Segments\ShellSegmentCache;
use App\Http\Requests\ShellSegmentOutputRequest;
use Illuminate\Http\Response;

final readonly class ShellSegmentOutputController
{
    public function __construct(private ShellSegmentCache $segments, private TerminalProcessQueue $queue) {}

    /**
     * Keeps the end of what a background process on a user's machine printed, sent with the key made for the process;
     * refuses any other key.
     */
    public function __invoke(ShellSegmentOutputRequest $request, string $segment): Response
    {
        $token = (string) $request->bearerToken();

        if (! $this->segments->acceptsToken($segment, $token)) {
            return new Response(status: Response::HTTP_UNAUTHORIZED);
        }

        $this->queue->keepOutput($segment, $request->getContent());

        return new Response(status: Response::HTTP_NO_CONTENT);
    }
}
