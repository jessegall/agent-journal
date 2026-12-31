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
            ->where('header.stageCount', 2)
            ->where('header.skip.href', route('setups.update', [
                'setup' => 'welcome',
                'change' => 'skip',
            ]))
            ->where('layout.back.href', route('setup.done', absolute: false).'?back=1')
            ->where('layout.options.0.choice', 'new')
            ->has('layout.options', 2)
            ->where('layout.options.1.href', route('setup.connect.github')));
    }

    public function test_a_setup_left_in_the_terminal_goes_on_there(): void
    {
        $this->actor();

        $this->post('/setup/local', ['next' => '/setup/local']);

        $this->get('/setup/connect')->assertRedirect(route('setup.connect.local'));
    }
}
