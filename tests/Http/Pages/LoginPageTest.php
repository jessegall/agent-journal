<?php

declare(strict_types=1);

namespace Tests\Http\Pages;

use App\Engine\Testing\Attributes\PageTest;
use App\Engine\Testing\EngineTestCase;
use App\Http\Pages\Login\LoginPage;
use Inertia\Testing\AssertableInertia;

#[PageTest(LoginPage::class)]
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

    public function test_a_signed_in_person_is_sent_on(): void
    {
        $this->actor();

        $this->get('/login')->assertRedirect();
    }

    public function test_a_visit_without_any_user_is_sent_to_the_setup(): void
    {
        $this->get('/login')->assertRedirect('/setup');
    }
}
