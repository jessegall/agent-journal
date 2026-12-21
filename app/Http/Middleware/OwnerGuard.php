<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Http\Support\OwnerCheck;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Keeps a page of the owners from everyone else, who finds nothing there.
 */
final readonly class OwnerGuard
{
    public function __construct(private OwnerCheck $owner) {}

    /**
     * Lets an owner through.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->owner->passes()) {
            throw new NotFoundHttpException();
        }

        return $next($request);
    }
}
