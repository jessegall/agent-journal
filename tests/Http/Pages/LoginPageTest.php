<?php

declare(strict_types=1);

namespace Tests\Http\Pages;

use App\Http\Pages\Login\LoginPage;
use Inertia\Testing\AssertableInertia;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(LoginPage::class)]
final class LoginPageTest extends EngineTestCase
{
    public function test_a_guest_sees_the_sign_in_page_with_its_texts(): void
    {
        $this->newActor();

        $this->get('/login')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('login/Index')
            ->where('emailLabel', __('core.pages.login.email_label'))
            ->where('passwordLabel', __('core.pages.login.password_label'))
            ->where('rememberLabel', __('core.pages.login.remember_label'))
            ->where('signingInLabel', __('core.pages.login.signing_in_label'))
            ->where('wrongNote', __('core.pages.login.wrong_note'))
            ->where('throttledNote', __('core.pages.login.throttled_note'))
            ->has('form')
            ->has('header')
            ->has('layout'));
    }

    public function test_a_signed_in_user_is_sent_on(): void
    {
        $this->actor();

        $this->get('/login')->assertRedirect();
    }

    public function test_a_visit_without_any_user_is_sent_to_the_setup(): void
    {
        $this->get('/login')->assertRedirect('/setup');
    }

    #[TestWith(['http://localhost/login', 'ada@example.com'])]
    #[TestWith(['https://journal.local/login', null])]
    public function test_a_journal_in_development_fills_in_its_sign_in_on_its_own_machine_alone(
        string $address,
        string|null $email,
    ): void {
        $this->newActor();
        $this->app->detectEnvironment(static fn (): string => 'local');
        config([
            'journal.web.local_sign_in.email' => 'ada@example.com',
            'journal.web.local_sign_in.password' => 'a password',
        ]);

        $this->get($address)->assertInertia(fn (AssertableInertia $page) => $page
            ->where('form.email', $email)
            ->where('form.password', $email === null ? null : 'a password'));
    }
}
