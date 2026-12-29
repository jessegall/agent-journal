<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Http\Contracts\KeepsPageApart;
use App\Http\Middleware\LimitActionResponse;
use App\Http\Middleware\LoadChildPage;
use Illuminate\Http\Request;
use Illuminate\Routing\Router;
use Illuminate\Testing\TestResponse;
use Inertia\Support\Header;
use Symfony\Component\HttpFoundation\Response;

/**
 * Opens a page from another one as the browser does, and makes it whole as Inertia's router does.
 */
trait SwitchesPages
{
    /**
     * What Inertia's answer says about the props, beside the props themselves.
     */
    private const array VALUE_FACTS = ['liveProps', 'scrollProps', 'onceProps'];

    /**
     * The page as Inertia gives it to a browser that shows none yet.
     *
     * @param  string  $address
     * @return array<string, mixed>
     */
    protected function openWhole(string $address): array
    {
        return json_decode((string) json_encode($this->get($address)->assertOk()->viewData('page')), true);
    }

    /**
     * The answer to a visit from the page shown to the address.
     *
     * @param  array<string, mixed>  $shown
     * @param  string  $address
     * @return TestResponse<Response>
     */
    protected function switchTo(array $shown, string $address): TestResponse
    {
        $this->withHeader(LoadChildPage::SHOWN_PAGE_HEADER, $shown['url']);

        return $this->reload($shown, LoadChildPage::CHILD_PAGE, $address);
    }

    /**
     * The answer to a visit that loads the whole address from the page shown, for which the browser names the values it
     * got once.
     *
     * @param  array<string, mixed>  $shown
     * @param  string  $address
     * @return TestResponse<Response>
     */
    protected function visitFrom(array $shown, string $address): TestResponse
    {
        $response = $this->get($address, [
            Header::INERTIA => 'true',
            Header::VERSION => $shown['version'],
            Header::EXCEPT_ONCE_PROPS => implode(',', array_keys($shown['onceProps'])),
        ]);

        $this->flushHeaders();

        return $response;
    }

    /**
     * What a reload of the props with the names gives, read from the address.
     *
     * @param  array<string, mixed>  $shown
     * @param  string  $names
     * @param  string  $address
     * @return TestResponse<Response>
     */
    protected function reload(array $shown, string $names, string $address): TestResponse
    {
        $response = $this->get($address, [
            Header::INERTIA => 'true',
            Header::VERSION => $shown['version'],
            Header::PARTIAL_COMPONENT => $shown['component'],
            Header::PARTIAL_ONLY => $names,
        ]);

        $this->flushHeaders();

        return $response;
    }

    /**
     * The response to an action pressed on the page shown, which gets what it changed: the page the action goes back to,
     * or the refusal of the action itself.
     *
     * @param  array<string, mixed>  $shown
     * @param  string  $method
     * @param  string  $address
     * @param  array<string, mixed>  $values
     * @param  array<string, string>  $headers  what the page sends with every request
     * @return TestResponse<Response>
     */
    protected function press(
        array $shown,
        string $method,
        string $address,
        array $values = [],
        array $headers = [],
    ): TestResponse {
        return $this->follow($shown, $method, $address, $values, [
            ...$headers,
            Header::PARTIAL_COMPONENT => $shown['component'],
            Header::PARTIAL_ONLY => LimitActionResponse::CHANGES,
            LimitActionResponse::ACTION_HEADER => 'pressed-action',
            LoadChildPage::SHOWN_PAGE_HEADER => $shown['url'],
        ]);
    }

    /**
     * The response to an action pressed on the page shown that names the props it wants itself.
     *
     * @param  array<string, mixed>  $shown
     * @param  string  $method
     * @param  string  $address
     * @param  array<string, mixed>  $values
     * @param  list<string>  $names
     * @return TestResponse<Response>
     */
    protected function pressFor(
        array $shown,
        string $method,
        string $address,
        array $values,
        array $names,
    ): TestResponse {
        return $this->follow($shown, $method, $address, $values, [
            Header::PARTIAL_COMPONENT => $shown['component'],
            Header::PARTIAL_ONLY => implode(',', $names),
            LimitActionResponse::ACTION_HEADER => 'pressed-action',
        ]);
    }

    /**
     * The response to what the browser sends to the address with the headers, which it sends again with the redirect.
     *
     * @param  array<string, mixed>  $shown
     * @param  string  $method
     * @param  string  $address
     * @param  array<string, mixed>  $values
     * @param  array<string, string>  $sent
     * @return TestResponse<Response>
     */
    private function follow(array $shown, string $method, string $address, array $values, array $sent): TestResponse
    {
        $headers = [
            Header::INERTIA => 'true',
            Header::VERSION => $shown['version'],
            'Referer' => url($shown['url']),
            ...$sent,
        ];

        $response = $this->{$method}($address, $values, $headers);

        if (! $response->isRedirect()) {
            return $response;
        }

        return $this->get((string) $response->headers->get('Location'), $headers);
    }

    /**
     * The page the browser shows after the response: merged into the page shown when both have the same component, without
     * what the answer drops.
     *
     * @param  array<string, mixed>  $shown
     * @param  array<string, mixed>  $sent
     * @return array<string, mixed>
     */
    protected static function shownAfter(array $shown, array $sent): array
    {
        $childPage = $sent['props']['childPage'];

        unset($sent['props']['childPage']);

        if ($shown['component'] !== $sent['component']) {
            return $sent;
        }

        $dropped = array_flip($childPage['dropped']);
        $kept = array_flip($childPage['kept']);

        $shown['liveProps'] = array_intersect_key($shown['liveProps'] ?? [], $kept);

        foreach (['props', ...self::VALUE_FACTS] as $fact) {
            $sent[$fact] = [...array_diff_key($shown[$fact] ?? [], $dropped), ...($sent[$fact] ?? [])];
        }

        return $sent;
    }

    /**
     * The page once the browser read the kept props again that nothing keeps up to date.
     *
     * @param  array<string, mixed>  $page
     * @param  array<string, mixed>  $sent
     * @return array<string, mixed>
     */
    private function withStaleReadAgain(array $page, array $sent): array
    {
        $followed = [
            ...array_keys($page['liveProps'] ?? []),
            ...array_keys($page['scrollProps'] ?? []),
            ...array_column($page['onceProps'] ?? [], 'prop'),
        ];

        $stale = array_diff($sent['props']['childPage']['kept'], $followed);

        if ($stale === []) {
            return $page;
        }

        $read = $this->reload($page, implode(',', $stale), $page['url'])->json();

        foreach (['props', ...self::VALUE_FACTS] as $fact) {
            $page[$fact] = [...($page[$fact] ?? []), ...($read[$fact] ?? [])];
        }

        return $page;
    }

    /**
     * Whether the page at the address is kept a document of its own.
     */
    protected function keepsApart(string $address): bool
    {
        $route = $this->app->make(Router::class)->getRoutes()->match(Request::create($address));

        return array_any(
            $route->gatherMiddleware(),
            static fn (mixed $name): bool => is_string($name) && is_a($name, KeepsPageApart::class, true),
        );
    }

    /**
     * Asserts that the page opened from the one shown is the same as the page opened whole.
     *
     * @param  array<string, mixed>  $shown
     * @param  array<string, mixed>  $whole
     * @param  string  $address
     * @return list<string> the names of the props the browser kept
     */
    protected function assertSameFrom(array $shown, array $whole, string $address): array
    {
        // A page with a version of its own is never put in place: the browser is told to load it whole.
        if ($shown['version'] !== $whole['version']) {
            $isApart = $this->keepsApart($shown['url']) || $this->keepsApart($address);

            $this->assertTrue($isApart, "{$address} from {$shown['url']}: only a page kept apart has its own version.");
            $this->switchTo($shown, $address)->assertStatus(Response::HTTP_CONFLICT);

            return [];
        }

        $sent = $this->switchTo($shown, $address)->assertOk()->json();
        $after = $this->withStaleReadAgain(self::shownAfter($shown, $sent), $sent);

        $this->assertSame($whole['component'], $after['component']);
        $this->assertSame($whole['url'], $after['url']);
        $this->assertEquals($whole['props'], $after['props'], "{$address} from {$shown['url']}");
        $this->assertEquals($whole['deferredProps'] ?? [], $after['deferredProps'] ?? []);

        foreach (self::VALUE_FACTS as $fact) {
            $this->assertEqualsCanonicalizing(array_keys($whole[$fact] ?? []), array_keys($after[$fact] ?? []));
        }

        $kept = $sent['props']['childPage']['kept'];

        $this->assertSame([], array_intersect($kept, array_keys($sent['props'])), 'A kept prop is not sent as well.');

        return $kept;
    }
}
