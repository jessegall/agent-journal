<?php

declare(strict_types=1);

namespace App\Http\Middleware\Web;

use App\Http\ChildPages\ChildPageVisit;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Symfony\Component\HttpFoundation\Response;

/**
 * Fills the child page placeholder when a partial visit moves between pages of the same record.
 */
final readonly class FillChildPagePlaceholder
{
    public function __construct(private ChildPageVisit $childPageVisit) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $route = $this->routeNameOf($request);
        $this->childPageVisit->restrictTo($request, $route);

        return $next($request);
    }

    private function routeNameOf(Request $request): string
    {
        $route = $request->route();

        if ($this->isRoute($route)) {
            return (string) $route->getName();
        }

        return '';
    }

    /** @phpstan-assert-if-true Route $route */
    private function isRoute(mixed $route): bool
    {
        return $route instanceof Route;
    }
}
