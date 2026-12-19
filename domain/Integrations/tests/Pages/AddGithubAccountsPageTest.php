<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Pages;

use App\Engine\Testing\Attributes\PageTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Integrations\Http\Pages\AddProject\AddGithubAccountsPage;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia;

#[PageTest(AddGithubAccountsPage::class)]
final class AddGithubAccountsPageTest extends EngineTestCase
{
    use SeedsIntegrations;

    public function test_a_viewer_with_github_connected_chooses_an_account_or_connects_another(): void
    {
        $this->fakeSecrets();
        $this->fakeGithub();

        $account = $this->connectedAccount($this->actor());

        $this->get(route('projects.add.github.accounts'))->assertInertia(fn (AssertableInertia $page) => $page
            ->component('dialog/Index')
            ->where('layout.title', __('integrations.pages.add_project.github_accounts.title'))
            ->has('layout.options', 2)
            ->where('layout.options.0.title', self::FAKE_LOGIN)
            ->where('layout.options.0.href', route('projects.add.github.accounts.choose', [
                'integration' => $account->id,
            ]))
            ->where('layout.options.1.href', route('projects.add.github')));
    }

    public function test_adding_a_project_from_github_opens_on_the_accounts_only_once_one_is_connected(): void
    {
        $this->fakeSecrets();
        $this->fakeGithub();

        $actor = $this->actor();

        $this->get(route('projects.add'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('addProject.options', fn (Collection $options): bool => $options->contains('href', route('projects.add.github'))));

        $this->connectedAccount($actor);

        $this->get(route('projects.add'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('addProject.options', fn (Collection $options): bool => $options->contains('href', route('projects.add.github.accounts'))));
    }
}
