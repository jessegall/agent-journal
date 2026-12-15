<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Testing\Attributes\PageTest;
use App\Engine\Testing\EngineTestCase;
use App\Http\Pages\Setups\FirstAccount\PasswordSetupPage;
use Inertia\Testing\AssertableInertia;

#[PageTest(PasswordSetupPage::class)]
final class PasswordSetupPageTest extends EngineTestCase
{
    public function test_the_step_shows_as_designed(): void
    {
        $this->get('/setup/password')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('setups/Password')
            ->where('header.stage', 3)
            ->where('createHref', route('setup.store')));
    }
}
