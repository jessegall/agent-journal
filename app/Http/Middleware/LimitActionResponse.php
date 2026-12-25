<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Controllers\RenderPageController;
use App\Http\Live\ActionChange;
use App\Http\Live\ActionChangeCache;
use App\Http\Live\RaisedGroupCollector;
use App\Http\Screens\Dto\PageAddress;
use App\Http\Screens\PageAddressReader;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Support\Header;
use Symfony\Component\HttpFoundation\Response;

/**
 * Limits the response of a page's action to what the action changed, and names the action in the live updates it causes.
 * An action that goes to another page gets that page without what the browser has of it and the action did not change.
 */
final readonly class LimitActionResponse
{
    /**
     * The name an action gives in place of the props of the page.
     */
    public const string CHANGES = '__changes__';

    /**
     * The header with the id the browser gave the action.
     */
    public const string ACTION_HEADER = 'Journal-Action';

    /**
     * The name under which the request keeps what an action changed that goes to another page.
     */
    private const string CHANGES_LEAVING = '__changes_leaving__';

    /**
     * What such an id looks like, as it goes on to every browser with the live updates.
     */
    private const string ACTION_ID = '/^[a-z0-9-]{1,40}$/';

    public function __construct(
        private ActionChangeCache $kept,
        private RaisedGroupCollector $raised,
        private PageAddressReader $addresses,
    ) {}

    /**
     * Keeps what the action raised, or finds what it changed for the page it goes back to.
     *
     * @param  Request  $request
     * @param  Closure(Request): Response  $next
     * @return Response
     */
    public function handle(Request $request, Closure $next): Response
    {
        $requestsChanges = $request->header(Header::PARTIAL_ONLY) === self::CHANGES;

        if (! $requestsChanges && ! $request->hasHeader(self::ACTION_HEADER)) {
            return $next($request);
        }

        $actionId = (string) $request->header(self::ACTION_HEADER);

        abort_unless(Str::isMatch(self::ACTION_ID, $actionId), Response::HTTP_BAD_REQUEST);

        if (! $request->isMethodSafe()) {
            $this->raised->causedBy($actionId);

            $response = $next($request);

            if ($requestsChanges) {
                $this->kept->keep($actionId, new ActionChange($this->raised->all()));
            }

            $this->raised->settle();

            return $response;
        }

        // The action names the values it wants itself.
        if (! $requestsChanges) {
            return $next($request);
        }

        $change = $this->kept->take($actionId);

        if ($change->isDefined() && $this->isShown($request)) {
            $request->attributes->set(self::CHANGES, $change);

            return $next($request);
        }

        $request->headers->set(Header::PARTIAL_ONLY, LoadChildPage::CHILD_PAGE);
        $request->attributes->set(self::CHANGES_LEAVING, $change);

        return $next($request);
    }

    /**
     * What the action that goes back to the page changed; none for a request that follows no action.
     *
     * @param  Request  $request
     * @return Option<ActionChange>
     */
    public static function changesIn(Request $request): Option
    {
        return $request->attributes->get(self::CHANGES, new None());
    }

    /**
     * What the action that goes to this other page changed; none for a request that follows no action, and for an action
     * of which that is not known.
     *
     * @param  Request  $request
     * @return Option<ActionChange>
     */
    public static function changesLeavingIn(Request $request): Option
    {
        return $request->attributes->get(self::CHANGES_LEAVING, new None());
    }

    /**
     * Whether the request reads the page the browser shows.
     */
    private function isShown(Request $request): bool
    {
        if (! isset($request->route()->defaults[RenderPageController::PAGE])) {
            return false;
        }

        $from = (string) $request->header(LoadChildPage::SHOWN_PAGE_HEADER);
        $requested = PageAddress::ofRequest($request);

        return $this->addresses->pageAt($from)->filter($requested->equals(...))->isDefined();
    }
}
