<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Controllers\RenderPageController;
use App\Http\Live\ActionChanges;
use App\Http\Live\ActionChangeStore;
use App\Http\Live\RaisedGroups;
use App\Http\Screens\Dto\PageAddress;
use App\Http\Screens\PageAddressReader;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Support\Header;
use Symfony\Component\HttpFoundation\Response;

/**
 * Has an action of a page answered with what it changed, and its live updates say which action caused them, so the tab
 * that pressed it does not read the same twice. The browser asks for the changes in place of naming props; the
 * request that runs the action keeps what it raised, and the page it goes back to sends the props that follow it. An
 * action that goes to another page is answered as a visit of that page, which keeps what the action did not change.
 */
final readonly class AnswerWithChanges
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
        private ActionChangeStore $store,
        private RaisedGroups $raised,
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
        $asksForChanges = $request->header(Header::PARTIAL_ONLY) === self::CHANGES;

        if (! $asksForChanges && ! $request->hasHeader(self::ACTION_HEADER)) {
            return $next($request);
        }

        $actionId = (string) $request->header(self::ACTION_HEADER);

        abort_unless(Str::isMatch(self::ACTION_ID, $actionId), Response::HTTP_BAD_REQUEST);

        if (! $request->isMethodSafe()) {
            $this->raised->causedBy($actionId);

            $response = $next($request);

            if ($asksForChanges) {
                $this->store->keep($actionId, new ActionChanges($this->raised->all()));
            }

            $this->raised->answered();

            return $response;
        }

        // The action named what it wants of the page itself.
        if (! $asksForChanges) {
            return $next($request);
        }

        $changes = $this->store->take($actionId);

        if ($changes->isDefined() && $this->isShown($request)) {
            $request->attributes->set(self::CHANGES, $changes);

            return $next($request);
        }

        $request->headers->set(Header::PARTIAL_ONLY, LoadChildPage::CHILD_PAGE);
        $request->attributes->set(self::CHANGES_LEAVING, $changes);

        return $next($request);
    }

    /**
     * What the action that goes back to the page changed; none for a request that answers no action.
     *
     * @param  Request  $request
     * @return Option<ActionChanges>
     */
    public static function changesIn(Request $request): Option
    {
        return $request->attributes->get(self::CHANGES, new None());
    }

    /**
     * What the action that goes to this other page changed; none for a request that answers no action, and for an action
     * of which that is not known.
     *
     * @param  Request  $request
     * @return Option<ActionChanges>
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
        $asked = PageAddress::ofRequest($request);

        return $this->addresses->pageAt($from)->filter($asked->equals(...))->isDefined();
    }
}
