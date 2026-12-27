<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Pages;

use Domain\Projects\Http\Pages\Setups\ProjectsConnectedSetupPage;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ProjectsConnectedSetupPage::class)]
final class ProjectsConnectedSetupPageTest extends EngineTestCase
{
    public function test_the_step_names_the_connected_projects_and_goes_on_to_the_accounts(): void
    {
        $this->actor();

        $this->post('/setup/local', ['next' => '/setup/local']);

        $this->get('/setup/connected')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('setups/Connected')
            ->where('header.stage', 3)
            ->has('projectNames', 1)
            ->where('nextStep.href', route('setup.accounts')));
    }
}
