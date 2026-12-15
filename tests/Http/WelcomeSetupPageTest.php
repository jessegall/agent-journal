<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Testing\Attributes\PageTest;
use App\Engine\Testing\EngineTestCase;
use App\Http\Pages\Setups\FirstAccount\WelcomeSetupPage;
use Inertia\Testing\AssertableInertia;

#[PageTest(WelcomeSetupPage::class)]
final class WelcomeSetupPageTest extends EngineTestCase
{
    public function test_the_step_shows_as_designed(): void
    {
        $this->get('/setup')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('setups/Welcome')
            ->where('header.stage', null)
            ->where('layout.isCentred', true)
            ->where('nextHref', route('setup.name')));
    }
}
