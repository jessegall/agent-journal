<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Dialogs\OpenDialogReader;
use App\Http\Live\ActionChanges;
use App\Http\Live\ChangedPropReader;
use App\Http\Middleware\AnswerWithChanges;
use App\Http\Middleware\LoadChildPage;
use App\Http\Pages\Contracts\RedirectingPage;
use App\Http\Pages\PageObject;
use App\Http\Support\EndpointRequestReader;
use Illuminate\Container\Container;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Response;
use Inertia\ResponseFactory;
use Inertia\Support\Header;

/**
 * Renders the page object a route names: the one way a page is drawn.
 */
final readonly class RenderPageController
{
    public const string PAGE = 'page';

    /**
     * The prop that says how a child page becomes whole.
     */
    private const string CHILD_PAGE = 'childPage';

    public function __construct(
        private ResponseFactory $inertia,
        private EndpointRequestReader $requests,
        private Container $app,
        private ChangedPropReader $changedProps,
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

        $page = $class::from();

        if ($page instanceof RedirectingPage) {
            foreach ($page->redirection() as $address) {
                return redirect($address);
            }
        }

        $props = $this->propsOf($page, $request, $dialogs);

        foreach (AnswerWithChanges::changesIn($request) as $changes) {
            return $this->answerWithChanges($request, $page->component(), $this->valuesOf($props), $changes);
        }

        return $this->inertia->render($page->component(), $props);
    }

    /**
     * The props by their names, as Inertia takes them from the page.
     *
     * @param  PageObject|array<string, mixed>  $props
     * @return array<string, mixed>
     */
    private function valuesOf(PageObject|array $props): array
    {
        return is_array($props) ? $props : $props->toArray();
    }

    /**
     * The page with only the props the action changed, as the answer to a reload that named them.
     *
     * @param  Request  $request
     * @param  string  $component
     * @param  array<string, mixed>  $props
     * @param  ActionChanges  $changes
     * @return Response
     */
    private function answerWithChanges(
        Request $request,
        string $component,
        array $props,
        ActionChanges $changes,
    ): Response {
        $names = $this->changedProps->changedNamesOf($component, $props, $changes);

        $request->headers->set(Header::PARTIAL_ONLY, implode(',', $names));

        return $this->inertia->render($component, $props);
    }

    /**
     * The names of the props an action changed that goes to the page; none for a visit.
     *
     * @param  PageObject  $page
     * @param  Request  $request
     * @return list<string>
     */
    private function changedNamesOn(PageObject $page, Request $request): array
    {
        foreach (AnswerWithChanges::changesLeavingIn($request) as $changes) {
            return $this->changedProps->changedNamesOf($page->component(), $page->toArray(), $changes);
        }

        return [];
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
        $sent = $page;

        foreach (LoadChildPage::childPageIn($request) as $childPage) {
            $unchanged = $childPage->keepingNoneOf($this->changedNamesOn($page, $request));

            $sent = $page->except(...$unchanged->kept);

            $added[self::CHILD_PAGE] = $unchanged;
        }

        foreach ($dialogs->read() as $dialog) {
            $added[OpenDialogReader::VALUE_NAME] = $dialog;
        }

        if ($added === []) {
            return $sent;
        }

        return [...$sent->toArray(), ...$added];
    }
}
