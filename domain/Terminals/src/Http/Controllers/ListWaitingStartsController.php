<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Controllers;

use Domain\Terminals\Http\Requests\ListWaitingStartsRequest;
use Domain\Terminals\Support\WaitingStarts;
use Illuminate\Http\JsonResponse;

/**
 * Says which agents of closed terminals wait for a program of this machine.
 */
final readonly class ListWaitingStartsController
{
    public function __construct(private WaitingStarts $starts) {}

    public function __invoke(ListWaitingStartsRequest $request): JsonResponse
    {
        $project = $request->project();
        $digest = $request->machineDigest();

        $starts = $this->starts->of(
            $request->ownerId(),
            $digest,
            $project->id,
            $request->startLevel(),
            $project->linkedFolder(),
        );

        return new JsonResponse(['starts' => $starts]);
    }
}
