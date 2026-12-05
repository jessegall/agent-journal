<?php

declare(strict_types=1);

namespace App\Http\Middleware\Web;

use App\Http\Pages\ChildPages\ChildPageRegistry;
use App\Http\Pages\ChildPages\ChildPageVisit;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Symfony\Component\HttpFoundation\Response;

/**
 * Fills the child page placeholder of a partial visit with the properties of the child page its route opens, so
 * Inertia reads only those; a route that opens no child page drops the placeholder, so its page is sent whole.
 */
final readonly class ReadChildPageProps
{
    public function __construct(private ChildPageRegistry $childPages, private ChildPageVisit $childPageVisit) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $route = $this->routeNameOf($request);
        $page = $this->childPages->pageRoutedAs($route);

        if ($page->isEmpty()) {
            $this->childPageVisit->dropPlaceholder($request);

            return $next($request);
        }

        $this->childPageVisit->restrictTo($request, $page->get());

        return $next($request);
    }

    private function routeNameOf(Request $request): string
    {
        $route = $request->route();

        if ($route instanceof Route) {
            return (string) $route->getName();
        }

        return '';
    }
}
