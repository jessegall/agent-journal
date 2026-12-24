<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Http\Middleware\AnswerWithChanges;
use App\Http\Middleware\LoadChildPage;
use Domain\Chat\Http\Requests\ChatRequest;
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
     * The answer to an action pressed on the page shown, which asks for what it changed: the page the action goes back
     * to, or the refusal of the action itself.
     *
     * @param  array<string, mixed>  $shown
     * @param  string  $method
     * @param  string  $address
     * @param  array<string, mixed>  $values
     * @return TestResponse<Response>
     */
    protected function press(array $shown, string $method, string $address, array $values = []): TestResponse
    {
        $cursor = $shown['props']['entries']['changeCursor'] ?? null;

        return $this->follow($shown, $method, $address, $values, [
            ...($cursor === null ? [] : [ChatRequest::CHANGE_CURSOR_HEADER => $cursor]),
            Header::PARTIAL_COMPONENT => $shown['component'],
            Header::PARTIAL_ONLY => AnswerWithChanges::CHANGES,
            AnswerWithChanges::ACTION_HEADER => 'pressed-action',
            LoadChildPage::SHOWN_PAGE_HEADER => $shown['url'],
        ]);
    }

    /**
     * The answer to what the browser sends to the address with the headers, which it sends again with the redirect.
     *
     * @param  array<string, mixed>  $shown
     * @param  string  $method
     * @param  string  $address
     * @param  array<string, mixed>  $values
     * @param  array<string, string>  $asked
     * @return TestResponse<Response>
     */
    protected function follow(array $shown, string $method, string $address, array $values, array $asked): TestResponse
    {
        $headers = [
            Header::INERTIA => 'true',
            Header::VERSION => $shown['version'],
            'Referer' => url($shown['url']),
            ...$asked,
        ];

        $sent = $this->{$method}($address, $values, $headers);

        return $sent->isRedirect() ? $this->get((string) $sent->headers->get('Location'), $headers) : $sent;
    }

    /**
     * The page the browser shows after the answer: merged into the page shown when both have the same component, without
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
            $sent[$fact] = array_diff_key([...($shown[$fact] ?? []), ...($sent[$fact] ?? [])], $dropped);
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
     * Asserts that the page opened from the one shown is the same as the page opened whole.
     *
     * @param  array<string, mixed>  $shown
     * @param  array<string, mixed>  $whole
     * @param  string  $address
     * @return list<string> the names of the props the browser kept
     */
    protected function assertSameFrom(array $shown, array $whole, string $address): array
    {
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
