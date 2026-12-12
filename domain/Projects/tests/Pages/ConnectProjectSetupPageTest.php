<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Pages;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Http\Pages\Setups\ConnectProjectSetupPage;
use Inertia\Testing\AssertableInertia;

#[Tests(ConnectProjectSetupPage::class)]
final class ConnectProjectSetupPageTest extends EngineTestCase
{
    public function test_the_step_shows_as_designed(): void
    {
        $this->actor();

        $this->get('/setup/connect')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('setups/Connect')
            ->where('header.stage', 1)
            ->where('header.stageCount', 4)
            ->where('layout.options.1.choice', 'local')
            ->where('localHref', route('setup.local.store')));
    }
}
