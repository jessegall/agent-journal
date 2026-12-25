<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Controllers\RenderPageController;
use App\Http\Screens\ChildPageReader;
use App\Http\Screens\Data\ChildPageData;
use App\Http\Screens\Dto\PageAddress;
use App\Http\Screens\PageAddressReader;
use Closure;
use Illuminate\Http\Request;
use Inertia\Support\Header;
use Symfony\Component\HttpFoundation\Response;

/**
 * Turns a visit for a child page into a visit of a page that leaves out what the browser has already. To the
 * browser it is a partial reload, whose answer it merges into the page shown; here it is a page like any other, so its
 * lazy, deferred and once props do what they always do.
 */
final readonly class LoadChildPage
{
    /**
     * The name a visit gives in place of the props of the page.
     */
    public const string CHILD_PAGE = '__child_page__';

    /**
     * The header of such a visit that names the address the browser shows.
     */
    public const string SHOWN_PAGE_HEADER = 'Journal-Shown-Page';

    public function __construct(private PageAddressReader $addresses, private ChildPageReader $pages) {}

    /**
     * Takes the request for a child page out and leaves what the page leaves out on the request.
     *
     * @param  Request  $request
     * @param  Closure(Request): Response  $next
     * @return Response
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->header(Header::PARTIAL_ONLY) !== self::CHILD_PAGE) {
            return $next($request);
        }

        $request->headers->remove(Header::PARTIAL_ONLY);
        $request->headers->remove(Header::PARTIAL_COMPONENT);

        foreach ($this->childPageOf($request) as $childPage) {
            $request->attributes->set(self::CHILD_PAGE, $childPage);

            $added = $this->pages->addedListsOf($this->destinationOf($request)->page, $childPage->kept);

            $request->headers->set(Header::RESET, implode(',', $added));
        }

        return $next($request);
    }

    /**
     * What the page the request opens leaves out; none for a request that is no such visit.
     *
     * @param  Request  $request
     * @return Option<ChildPageData>
     */
    public static function childPageIn(Request $request): Option
    {
        return Option::fromValue($request->attributes->get(self::CHILD_PAGE));
    }

    /**
     * What the browser keeps and drops of the page it shows; none when the request or the address shown opens no page.
     *
     * @param  Request  $request
     * @return Option<ChildPageData>
     */
    private function childPageOf(Request $request): Option
    {
        if (! isset($request->route()->defaults[RenderPageController::PAGE])) {
            return new None();
        }

        $from = (string) $request->header(self::SHOWN_PAGE_HEADER);
        $destination = $this->destinationOf($request);

        foreach ($this->addresses->pageAt($from) as $shown) {
            $kept = $this->keptNamesOf($request, $shown, $destination);

            return new Some($this->childPageBetween($from, $shown, $destination, $kept));
        }

        return new None();
    }

    /**
     * The names of the values the browser keeps of the page shown: none after an action of which the changes are not
     * known, as it may have changed all of them.
     *
     * @param  Request  $request
     * @param  PageAddress  $shown
     * @param  PageAddress  $destination
     * @return list<string>
     */
    private function keptNamesOf(Request $request, PageAddress $shown, PageAddress $destination): array
    {
        $isOfAction = $request->hasHeader(LimitActionResponse::ACTION_HEADER);

        if ($isOfAction && LimitActionResponse::changesLeavingIn($request)->isEmpty()) {
            return [];
        }

        return $this->pages->keptNamesBetween($shown, $destination);
    }

    /**
     * What the browser keeps and drops of the page shown, as another one opens.
     *
     * @param  string  $from
     * @param  PageAddress  $shown
     * @param  PageAddress  $destination
     * @param  list<string>  $kept
     * @return ChildPageData
     */
    private function childPageBetween(
        string $from,
        PageAddress $shown,
        PageAddress $destination,
        array $kept,
    ): ChildPageData {
        return ChildPageData::from([
            'from' => $from,
            'kept' => $kept,
            'dropped' => $this->pages->droppedNamesBetween($shown, $destination),
        ]);
    }

    /**
     * The page the request opens.
     */
    private function destinationOf(Request $request): PageAddress
    {
        return PageAddress::ofRequest($request);
    }
}
