<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers\Hooks\Concerns;

use App\Deprecated\Drivers\Hooks\Data\HookFailure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * A failure a driver's hook call reads as a hook failure with its own status; any other request is answered by the
 * journal's usual rendering.
 *
 * @deprecated
 */
trait RendersHookFailure
{
    /**
     * The routes a driver's hook calls reach.
     *
     * @var list<string>
     */
    private const array HOOK_ROUTES = [
        'hooks.reply',
        'hooks.journal.*',
    ];

    public function render(Request $request): JsonResponse|null
    {
        if (! $request->routeIs(self::HOOK_ROUTES)) {
            return null;
        }

        $failure = HookFailure::from(['message' => $this->getMessage()]);

        return new JsonResponse($failure, $this->hookStatus());
    }

    /**
     * The status the hook call answers with.
     */
    abstract protected function hookStatus(): int;
}
