<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Pages\Contracts\RedirectingPage;
use App\Http\Pages\PageObject;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Response;
use Inertia\ResponseFactory;

/**
 * Renders the page object a route names: the one way a page is drawn.
 */
final readonly class RenderPageController
{
    /**
     * The page.
     */
    public const string PAGE = 'page';

    public function __construct(private ResponseFactory $inertia) {}

    /**
     * Makes the route's page object for the request and renders its component with it, or redirects when the page says so.
     */
    public function __invoke(Request $request): Response|RedirectResponse
    {
        /**
         * @var class-string<PageObject> $class
         */
        $class = $request->route()->defaults[self::PAGE];
        $page = $class::from([]);

        if ($page instanceof RedirectingPage) {
            foreach ($page->redirection() as $address) {
                return redirect($address);
            }
        }

        return $this->inertia->render($page->component(), $page);
    }
}
