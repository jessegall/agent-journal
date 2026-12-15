<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Pages;

use App\Engine\Testing\Attributes\PageTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Http\Pages\Setups\ProjectsConnectedSetupPage;
use Inertia\Testing\AssertableInertia;

#[PageTest(ProjectsConnectedSetupPage::class)]
final class ProjectsConnectedSetupPageTest extends EngineTestCase
{
    public function test_the_step_shows_as_designed(): void
    {
        $this->actor();

        $this->post('/setup/local', ['next' => '/setup/local']);

        $this->get('/setup/connected')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('setups/Connected')
            ->where('header.stage', 3)
            ->has('projectNames', 1)
            ->where('nextHref', route('setup.accounts')));
    }
}
