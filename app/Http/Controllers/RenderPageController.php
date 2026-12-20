<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Dialogs\OpenDialogReader;
use App\Http\Pages\Contracts\RedirectingPage;
use App\Http\Pages\PageObject;
use App\Http\Screens\Data\KeptPropsData;
use App\Http\Screens\Dto\PageAddress;
use App\Http\Screens\KeptValueReader;
use App\Http\Screens\PageAddressReader;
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
    /**
     * The page.
     */
    public const string PAGE = 'page';

    /**
     * The header of a visit that names the address the browser shows.
     */
    public const string SHOWN_PAGE_HEADER = 'Journal-Shown-Page';

    /**
     * The prop that names what the page leaves out.
     */
    private const string KEPT_PROPS = 'keptProps';

    public function __construct(
        private ResponseFactory $inertia,
        private PageAddressReader $addresses,
        private KeptValueReader $keptProps,
    ) {}

    /**
     * Makes the route's page object for the request and renders its component with it, or redirects when the page says so.
     * The props the browser has from the page it shows are left out.
     */
    public function __invoke(Request $request, OpenDialogReader $dialogs): Response|RedirectResponse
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

        return $this->inertia->render($page->component(), $this->propsOf($page, $request, $dialogs));
    }

    /**
     * What the page sends: without the values the browser kept, or with the dialog that is open over it.
     *
     * @param  PageObject  $page
     * @param  Request  $request
     * @param  OpenDialogReader  $dialogs
     * @return PageObject|array<string, mixed>
     */
    private function propsOf(PageObject $page, Request $request, OpenDialogReader $dialogs): PageObject|array
    {
        foreach ($this->keptPropsOf($request) as $kept) {
            $props = $page->except(...$kept->names)->toArray();

            return [
                ...$props,
                self::KEPT_PROPS => $kept,
            ];
        }

        foreach ($dialogs->read() as $dialog) {
            return [
                ...$page->toArray(),
                OpenDialogReader::VALUE_NAME => $dialog,
            ];
        }

        return $page;
    }

    /**
     * The props of the page that the browser has already; none for a visit that does not name the page it shows, for one
     * that reads a part of a page, and when the two pages have nothing in common.
     *
     * @param  Request  $request
     * @return Option<KeptPropsData>
     */
    private function keptPropsOf(Request $request): Option
    {
        $isPartial = $request->headers->has(Header::PARTIAL_COMPONENT);

        $address = Option::fromValue($request->header(self::SHOWN_PAGE_HEADER))
            ->filterNot(static fn (): bool => $isPartial);

        foreach ($address as $from) {
            foreach ($this->addresses->pageAt($from) as $shown) {
                $names = $this->keptProps->namesBetween($shown, PageAddress::ofRequest($request));

                return Option::when($names !== [], static fn (): KeptPropsData => KeptPropsData::from([
                    'from' => $from,
                    'names' => $names,
                ]));
            }
        }

        return new None();
    }
}
