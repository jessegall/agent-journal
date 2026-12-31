<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Concerns;

use App\Engine\Drivers\Contracts\DisposableAgent;
use App\Engine\Options\Option;
use Domain\Terminals\Dto\TerminalScreen;
use Domain\Terminals\Enums\MenuHeader;
use Domain\Terminals\Tests\Support\MockNavigator;
use Illuminate\Testing\TestResponse;

/**
 * Shows a menu the journal does not know in a terminal, with an agent that names one line of it.
 */
trait ShowsMenus
{
    private const string THEMES = "Choose a theme\n❯ 1. Auto\n2. Dark\n3. Light\nenter to confirm · esc to cancel";

    /**
     * What a terminal sends of a screen that ends with the menu.
     */
    private static function sent(string $menu, string $above = ''): string
    {
        return base64_encode($menu).' '.base64_encode($above.$menu);
    }

    /**
     * The screen that ends with the menu.
     */
    private static function screenOf(string $menu, string $above = ''): TerminalScreen
    {
        return TerminalScreen::ofSent(self::sent($menu, $above))->get();
    }

    /**
     * The sign of the terminal with the token that shows the menu.
     */
    private function show(string $token, string $menu, string $above = ''): TestResponse
    {
        return $this->signOf($token, body: self::sent($menu, $above));
    }

    /**
     * A sign of the terminal with the token, with the headers and the body.
     *
     * @param  string  $token
     * @param  array<string, string>  $headers
     * @param  string  $body
     * @return TestResponse
     */
    private function signOf(string $token, array $headers = [], string $body = ''): TestResponse
    {
        $server = $this->transformHeadersToServerVars([
            'Authorization' => "Bearer {$token}",
            'Content-Type' => 'text/plain',
            ...$headers,
        ]);

        return $this->call('POST', route('terminals.sign'), server: $server, content: $body)->assertNoContent();
    }

    /**
     * Asserts what the answer has the terminal do with the menu.
     */
    private function assertAnswer(string $answer, string $menu, TestResponse $response): void
    {
        $response->assertHeader(MenuHeader::Choice->value, self::screenOf($menu)->name.' '.$answer);
    }

    /**
     * Has every disposable agent answer with the number of the line; without one no account gives an answer.
     *
     * @param  Option<int>  $line
     * @return MockNavigator
     */
    private function navigatorSays(Option $line): MockNavigator
    {
        $agent = new MockNavigator($line);

        $this->app->instance(DisposableAgent::class, $agent);

        return $agent;
    }
}
