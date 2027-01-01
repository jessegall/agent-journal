<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Http\Pages\Setups\FirstAccount\EmailSetupPage;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(EmailSetupPage::class)]
final class EmailSetupPageTest extends EngineTestCase
{
    public function test_the_step_shows_as_designed(): void
    {
        $this->post('/setup/name', ['first_name' => 'Ada']);

        $this->get('/setup/email')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('setups/Email')
            ->where('header.stage', 2)
            ->where('layout.title', __('core.pages.setups.first_account.email.title')));
    }
}
