<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Requests\Web\DeclaredPageRequest;
use App\Support\ClientDeclarations;
use App\Web\DeclaredRouteKey;
use App\Web\PageProps;
use App\Web\WindowStateHeader;
use Illuminate\Routing\Route;
use Inertia\Response;
use Inertia\ResponseFactory;

/**
 * Serves every declared page: the route says which page, and the page's own declaration says what it shows.
 */
final readonly class PageController
{
    public function __construct(
        private ClientDeclarations $declarations,
        private ResponseFactory $inertia,
        private WindowStateHeader $windowState,
    ) {}

    public function __invoke(Route $route, DeclaredPageRequest $request, PageProps $props): Response
    {
        $page = $this->declarations->page(DeclaredRouteKey::of($route));
        $this->windowState->read($request)->attachTo($request);

        return $this->inertia->render($page->componentName(), $props->forPage($page, $request));
    }
}
