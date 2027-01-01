<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Controllers;

use Domain\Terminals\Data\TerminalAgentStartData;
use Domain\Terminals\Http\Requests\TakeWaitingStartRequest;
use Domain\Terminals\Support\WaitingStarts;
use Illuminate\Http\JsonResponse;

/**
 * Gives one program the start of a waiting agent; any later one is refused.
 */
final readonly class TakeWaitingStartController
{
    public function __construct(private WaitingStarts $starts) {}

    public function __invoke(TakeWaitingStartRequest $request, string $chat): JsonResponse
    {
        return $this->starts
            ->take(
                $chat,
                $request->ownerId(),
                $request->machineDigest(),
                $request->previousRunId(),
                $request->version(),
                $request->tokenHash(),
                $request->project()->id,
                $request->project()->linkedFolder(),
            )
            ->map(static fn (TerminalAgentStartData $start): JsonResponse => new JsonResponse($start))
            ->getOrCall(static fn (): JsonResponse => new JsonResponse(['taken' => true], JsonResponse::HTTP_CONFLICT));
    }
}
