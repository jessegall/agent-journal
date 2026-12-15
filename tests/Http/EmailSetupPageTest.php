<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Testing\Attributes\PageTest;
use App\Engine\Testing\EngineTestCase;
use App\Http\Pages\Setups\FirstAccount\EmailSetupPage;
use Inertia\Testing\AssertableInertia;

#[PageTest(EmailSetupPage::class)]
final class EmailSetupPageTest extends EngineTestCase
{
    public function test_the_step_shows_as_designed(): void
    {
        $this->post('/setup/name', ['first_name' => 'Ada']);

        $this->get('/setup/email')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('setups/Email')
            ->where('header.stage', 2)
            ->where('layout.title', fn (string $title): bool => str_ends_with($title, 'Ada')));
    }
}
