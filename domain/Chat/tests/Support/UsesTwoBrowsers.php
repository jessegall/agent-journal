<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Support;

use Illuminate\Support\Facades\Route;

/**
 * Requests of one user from two browsers, each with a session of its own.
 */
trait UsesTwoBrowsers
{
    /**
     * The session of the user's first browser.
     */
    protected const string FIRST = 'firstBrowserfirstBrowserfirstBrowser1234';

    /**
     * The session of the user's second browser.
     */
    protected const string SECOND = 'secondBrowsersecondBrowsersecondBrowser1';

    /**
     * Goes on in the browser with the session, as a new request of it.
     */
    protected function inBrowser(string $sessionId): static
    {
        $this->app->forgetScopedInstances();

        // The router keeps the controllers of an earlier request, with what was made for that one.
        foreach (Route::getRoutes()->getRoutes() as $route) {
            $route->flushController();
        }

        return $this->withCookie((string) config('session.cookie'), $sessionId);
    }

    /**
     * The chats whose tabs the browser shows on the page of the chat.
     *
     * @param  string  $sessionId
     * @param  string  $chatId
     * @return list<string>
     */
    protected function tabsIn(string $sessionId, string $chatId): array
    {
        $tabs = $this->inBrowser($sessionId)->get("/chats/{$chatId}")->assertOk()->inertiaProps('layout.tabs');

        return array_column($tabs, 'key');
    }
}
