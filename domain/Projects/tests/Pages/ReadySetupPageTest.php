<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Pages;

use App\Engine\Testing\Attributes\PageTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Http\Pages\Setups\ReadySetupPage;
use Inertia\Testing\AssertableInertia;

#[PageTest(ReadySetupPage::class)]
final class ReadySetupPageTest extends EngineTestCase
{
    public function test_the_step_shows_as_designed(): void
    {
        $this->actor();

        $this->get('/setup/ready')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('setups/Ready')
            ->where('layout.isCentred', true)
            ->where('nextHref', route('setups.update', 'welcome')));
    }
}
