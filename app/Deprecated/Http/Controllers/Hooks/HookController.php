<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Controllers\Hooks;

use App\Deprecated\Drivers\Hooks\Data\HookResponse;
use App\Deprecated\Http\Hooks\DriverHookReply;
use Illuminate\Http\JsonResponse;

/**
 * Answers one native hook call: the adapter reads the payload, shell commands included, before the state machine
 * takes the stack lock, and the reply goes back to the host exactly as it was recorded.
 *
 * @deprecated
 */
final readonly class HookController
{
    /**
     * The replies are made per call: a controller lives on its route across requests, so anything that holds the
     * calling agent must not be kept on it.
     */
    public function __invoke(DriverHookReply $replies): JsonResponse
    {
        return new JsonResponse(HookResponse::from($replies->reply()));
    }
}
