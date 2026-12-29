<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Engine\Domains\PageMemory;
use App\Engine\Domains\QueryMemory;
use App\Http\Controllers\RenderPageController;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Has a request for a page send the same query to the database once, and its parts share what they read.
 */
final readonly class RememberPageQueries
{
    public function __construct(private QueryMemory $queries, private PageMemory $page) {}

    /**
     * Keeps the answers of the database and what the parts of the page made of them, until the page is there.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! isset($request->route()->defaults[RenderPageController::PAGE])) {
            return $next($request);
        }

        $make = static fn (): Response => $next($request);

        return $this->queries->during(fn (): Response => $this->page->during($make));
    }
}
