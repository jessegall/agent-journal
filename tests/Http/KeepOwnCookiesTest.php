<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Http\Middleware\KeepOwnCookies;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Testing\TestResponse;
use Override;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\Response;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * A browser with two journals at one host, each on a port of its own.
 */
#[TestSubject(KeepOwnCookies::class)]
final class KeepOwnCookiesTest extends EngineTestCase
{
    private User $user;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->user = $this->newActor();
    }

    public function test_two_journals_share_no_cookie_but_the_one_a_page_reads(): void
    {
        $first = $this->cookiesOf($this->signIn());

        Auth::logout();
        config(['session.cookie' => 'journal-second-session']);

        $second = $this->cookiesOf($this->signIn());

        $this->assertContains($this->rememberName(), array_keys($second));
        $this->assertSame(['XSRF-TOKEN'], array_keys(array_intersect_key($first, $second)));
    }

    public function test_a_user_stays_remembered_under_the_own_name_and_under_the_one_from_before(): void
    {
        $value = $this->cookiesOf($this->signIn())[$this->rememberName()];

        foreach ([$this->rememberName(), Auth::guard()->getRecallerName()] as $name) {
            $this->forgetSession();

            $this->withUnencryptedCookie($name, $value)->get('/inboxes');
            $this->assertAuthenticatedAs($this->user);
        }
    }

    public function test_signing_out_takes_away_the_own_cookie_alone(): void
    {
        $value = $this->cookiesOf($this->signIn())[$this->rememberName()];

        $gone = $this->withUnencryptedCookie($this->rememberName(), $value)->post('/logout');
        $cookies = $this->sentBy($gone);

        $this->assertTrue($cookies[$this->rememberName()]->isCleared());
        $this->assertArrayNotHasKey(Auth::guard()->getRecallerName(), $cookies);
    }

    /**
     * Signs the user in, to be remembered.
     *
     * @return TestResponse<Response>
     */
    private function signIn(): TestResponse
    {
        return $this->post('/login', [
            'email' => $this->user->email,
            'password' => 'secret-words',
            'remember' => true,
        ]);
    }

    /**
     * Goes on as a browser that was closed: no user is signed in, and only the cookies that stay are sent.
     */
    private function forgetSession(): void
    {
        $this->unencryptedCookies = [];
        $this->app->make('session')->flush();
        Auth::forgetGuards();

        $this->get('/login')->assertOk();
        $this->assertGuest();
        Auth::forgetGuards();
    }

    /**
     * The values of the cookies, by the names the browser keeps them under.
     *
     * @param  TestResponse<Response>  $response
     * @return array<string, string>
     */
    private function cookiesOf(TestResponse $response): array
    {
        return array_map(static fn (Cookie $cookie): string => (string) $cookie->getValue(), $this->sentBy($response));
    }

    /**
     * The cookies of the answer by their names.
     *
     * @param  TestResponse<Response>  $response
     * @return array<string, Cookie>
     */
    private function sentBy(TestResponse $response): array
    {
        $cookies = [];

        foreach ($response->headers->getCookies() as $cookie) {
            $cookies[$cookie->getName()] = $cookie;
        }

        return $cookies;
    }

    /**
     * The name the browser keeps the cookie of a remembered user under.
     */
    private function rememberName(): string
    {
        return $this->app->make(KeepOwnCookies::class)->nameOf(Auth::guard()->getRecallerName());
    }
}
