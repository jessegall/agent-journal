<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Controllers\Hooks;

use App\Deprecated\States\Contracts\StackInspector;
use App\Deprecated\States\Data\StackTarget;
use Illuminate\Http\JsonResponse;

/**
 * Shows a signed-in user one agent's stack and the walk of its last answered call.
 *
 * @deprecated
 */
final readonly class StackInspectionController
{
    public function __construct(private StackInspector $inspections) {}

    public function __invoke(string $agentId, string $sessionId): JsonResponse
    {
        return new JsonResponse($this->inspections->forTarget(new StackTarget($agentId, $sessionId)));
    }
}
