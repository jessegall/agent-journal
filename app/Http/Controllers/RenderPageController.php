<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Dialogs\OpenDialogReader;
use App\Http\Middleware\LoadChildPage;
use App\Http\Pages\Contracts\RedirectingPage;
use App\Http\Pages\PageObject;
use App\Http\Support\EndpointRequestReader;
use Illuminate\Container\Container;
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

    /**
     * The prop that says how a child page becomes whole.
     */
    private const string CHILD_PAGE = 'childPage';

    public function __construct(
        private ResponseFactory $inertia,
        private EndpointRequestReader $requests,
        private Container $app,
    ) {}

    /**
     * Validates the page's own request, makes the route's page object and renders its component with it, or redirects when the page says so.
     */
    public function __invoke(Request $request, OpenDialogReader $dialogs): Response|RedirectResponse
    {
        /**
         * @var class-string<PageObject> $class
         */
        $class = $request->route()->defaults[self::PAGE];

        foreach ($this->requests->requestOf($request->route()) as $own) {
            $this->app->make($own);
        }

        $page = $class::from([]);

        if ($page instanceof RedirectingPage) {
            foreach ($page->redirection() as $address) {
                return redirect($address);
            }
        }

        return $this->inertia->render($page->component(), $this->propsOf($page, $request, $dialogs));
    }

    /**
     * What the page sends, with the dialog that is open over it; a child page leaves out what the browser has, and says so.
     *
     * @param  PageObject  $page
     * @param  Request  $request
     * @param  OpenDialogReader  $dialogs
     * @return PageObject|array<string, mixed>
     */
    private function propsOf(PageObject $page, Request $request, OpenDialogReader $dialogs): PageObject|array
    {
        $added = [];

        foreach (LoadChildPage::childPageIn($request) as $childPage) {
            $page = $page->except(...$childPage->kept);

            $added[self::CHILD_PAGE] = $childPage;
        }

        foreach ($dialogs->read() as $dialog) {
            $added[OpenDialogReader::VALUE_NAME] = $dialog;
        }

        if ($added === []) {
            return $page;
        }

        return [...$page->toArray(), ...$added];
    }
}
