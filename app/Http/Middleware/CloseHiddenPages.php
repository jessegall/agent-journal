<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Http\Support\PageVisibilityReader;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Keeps a page an extension hides from the signed-in user, who finds nothing there.
 */
final readonly class CloseHiddenPages
{
    public function __construct(private PageVisibilityReader $visibility, private CurrentActor $current) {}

    /**
     * Passes the request on when the user sees its address.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $this->visibility->forget();

        if ($request->user() !== null && ! $this->sees($request)) {
            throw new NotFoundHttpException();
        }

        // An action can change what the user sees, and its answer brings the menu along.
        if (! $request->isMethodSafe()) {
            $this->visibility->forget();
        }

        return $next($request);
    }

    /**
     * Whether the signed-in user sees the address of the request.
     */
    private function sees(Request $request): bool
    {
        return $this->visibility->seesAddress($this->current->actor(), $request->getRequestUri());
    }
}
