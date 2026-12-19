<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Pages;

use App\Engine\Testing\Attributes\PageTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Integrations\Http\Pages\AddProject\AddGithubCommandPage;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Inertia\Testing\AssertableInertia;

#[PageTest(AddGithubCommandPage::class)]
final class AddGithubCommandPageTest extends EngineTestCase
{
    use SeedsIntegrations;

    public function test_the_command_shows_in_the_dialog_and_goes_on_to_the_repositories_there(): void
    {
        $account = $this->waitingAccount($this->actor());

        $this->withSession(['setup.github' => [
            'accountId' => $account->id,
            'importId' => null,
        ]])
            ->get(route('projects.add.github.command'))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('dialog/Index')
                ->where('dialog.title', __('projects.add_project_dialog.title'))
                ->where('body.path', 'components/setups/GithubCommandStep')
                ->where('githubCommand.command', str_contains(?, '/integrations/github/'))
                ->where('isConnected', false)
                ->where('nextHref', route('projects.add.github.repositories')));
    }

    public function test_a_command_that_ran_out_makes_place_for_a_new_one(): void
    {
        $account = $this->waitingAccount($this->actor());

        $this->withSession(['setup.github' => [
            'accountId' => $account->id,
            'importId' => null,
        ]]);

        $this->travel(11)->minutes();

        $ended = $this->get(route('projects.add.github.command'))->assertInertia(
            fn (AssertableInertia $page) => $page->where('githubCommand.command', null)->has('githubCommand.renewal'),
        );

        $this->post($ended->inertiaProps('githubCommand.renewal.href'))->assertRedirect();

        $this->get(route('projects.add.github.command'))->assertInertia(
            fn (AssertableInertia $page) => $page->where(
                'githubCommand.command',
                str_contains(?, '/integrations/github/'),
            ),
        );
    }
}
