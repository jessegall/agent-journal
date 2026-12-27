<?php

declare(strict_types=1);

namespace Tests\Http;

use Domain\Projects\Http\Pages\Setups\ConnectProjectSetupPage;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ConnectProjectSetupPage::class)]
final class ConnectProjectWaysTest extends EngineTestCase
{
    public function test_the_step_shows_as_designed(): void
    {
        $this->actor();

        $this->get('/setup/connect')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('setups/Connect')
            ->where('header.stage', 1)
            ->where('header.stageCount', 4)
            ->where('header.skip.href', route('setups.update', [
                'setup' => 'welcome',
                'change' => 'skip',
            ]))
            ->missing('layout.back')
            ->where('layout.options.0.href', route('setup.connect.new'))
            ->where('layout.options.1.href', route('setup.connect.folder'))
            ->where('layout.options.2.href', route('setup.connect.github')));
    }
}
