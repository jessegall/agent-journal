<?php

declare(strict_types=1);

namespace App\Http\Controllers\Hooks;

use App\Drivers\Contracts\TerminalProcessQueue;
use App\Engine\Shell\Data\UsedMemoryData;
use App\Engine\Shell\Segments\ShellSegmentCache;
use App\Http\Requests\ShellSegmentOutputRequest;
use Illuminate\Http\Response;

final readonly class ShellSegmentOutputController
{
    /**
     * The header with the most memory the process held until now, as UsedMemoryData reads it.
     */
    private const string MEMORY_HEADER = 'Journal-Memory';

    public function __construct(private ShellSegmentCache $segments, private TerminalProcessQueue $queue) {}

    /**
     * Keeps the end of what a background process on a user's machine printed, and the most memory it held, sent with
     * the key made for the process; refuses any other key.
     */
    public function __invoke(ShellSegmentOutputRequest $request, string $segment): Response
    {
        $token = (string) $request->bearerToken();

        if (! $this->segments->acceptsToken($segment, $token)) {
            return new Response(status: Response::HTTP_UNAUTHORIZED);
        }

        $this->queue->keepOutput($segment, $request->getContent());

        foreach (UsedMemoryData::fromReport((string) $request->header(self::MEMORY_HEADER)) as $memory) {
            $this->queue->keepMemory($segment, $memory);
        }

        return new Response(status: Response::HTTP_NO_CONTENT);
    }
}
