<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Pages;

use App\Engine\Testing\Attributes\PageTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Integrations\Http\Pages\AddProject\AddGithubProjectPage;
use Domain\Integrations\Http\Pages\Setups\GithubSetupPage;
use Inertia\Testing\AssertableInertia;

#[PageTest(AddGithubProjectPage::class)]
final class AddGithubProjectPageTest extends EngineTestCase
{
    public function test_the_github_way_opens_in_the_dialog_over_the_projects_with_the_setup_s_choices(): void
    {
        $this->actor();

        $this->get(route('projects.add.github'))->assertInertia(fn (AssertableInertia $page) => $page
            ->component('dialog/Index')
            ->where('dialog.title', __('projects.add_project_dialog.title'))
            ->where('body.owner', 'Integrations')
            ->where('body.path', 'components/setups/GithubStep')
            ->where('layout.title', GithubSetupPage::stepTitle())
            ->where('layout.options.0.choice', GithubSetupPage::COMMAND)
            ->where('layout.options.1.choice', GithubSetupPage::TOKEN)
            ->where('commandStepHref', route('projects.add.github.command', absolute: false))
            ->where('tokenHref', route('projects.add.github.token')));
    }

    public function test_the_command_way_makes_the_account_and_goes_on_to_its_command_in_the_dialog(): void
    {
        $this->actor();

        $next = route('projects.add.github.command', absolute: false);

        $this->post(route('setup.connect.github.account.store'), ['next' => $next])
            ->assertRedirect(route('projects.add.github.command'));
    }
}
