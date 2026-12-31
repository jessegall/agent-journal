<?php

declare(strict_types=1);

namespace Tests\Support;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;

/**
 * Answers the question for the password as the browser does: in the same session, with the id the question came with.
 *
 * @phpstan-require-extends EngineTestCase
 */
trait ConfirmsPasswords
{
    /**
     * Keeps one session over the requests that follow, as a browser does by its cookie.
     */
    private function openBrowser(string $sessionId = 'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa'): void
    {
        $this->withExceptionHandling();
        $this->withCookie(config('session.cookie'), $sessionId);
    }

    /**
     * Signs in on the sign-in page and keeps the session that gives, with nobody signed in by the test itself.
     */
    private function signInFromPage(string $email, string $password = 'secret-words'): void
    {
        Auth::forgetGuards();

        $this->openBrowser(Str::random(40));
        $this->post('/login', ['email' => $email, 'password' => $password])->assertRedirect('/');
        $this->openBrowser($this->app['session']->getId());

        Auth::forgetGuards();
    }

    /**
     * Sends the password for the request the question is about.
     */
    private function confirmPassword(TestResponse $question, string $password = 'secret-words'): TestResponse
    {
        $question->assertStatus(423)->assertHeader('Journal-Password', 'needed');

        return $this->sendPassword($question->json('id'), $password);
    }

    /**
     * Sends the password with an id.
     */
    private function sendPassword(string $keptId, string $password = 'secret-words'): TestResponse
    {
        return $this->post('/confirm-password', ['id' => $keptId, 'password' => $password]);
    }
}
