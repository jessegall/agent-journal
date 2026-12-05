<?php

declare(strict_types=1);

namespace App\Http\Middleware\Web;

use App\Access\Contracts\VisibilityCheck;
use App\Http\Navigation\VisibilityCheckRunner;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Lets a page or action run only when the signed-in actor passes the named visibility check; a refused actor gets the
 * same plain 404 as a page that does not exist.
 */
final readonly class RequireCheck
{
    public function __construct(private VisibilityCheckRunner $checks) {}

    /**
     * @param  Closure(Request): Response  $next
     * @param  class-string<VisibilityCheck>  $check
     */
    public function handle(Request $request, Closure $next, string $check): Response
    {
        if (! $this->checks->allow([$check])) {
            throw new NotFoundHttpException();
        }

        return $next($request);
    }
}
