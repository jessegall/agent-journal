<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Pages;

use App\Engine\Testing\Attributes\PageTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Integrations\Data\GithubTokenData;
use Domain\Integrations\Http\Pages\AddProject\AddGithubTokenPage;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Inertia\Testing\AssertableInertia;

#[PageTest(AddGithubTokenPage::class)]
final class AddGithubTokenPageTest extends EngineTestCase
{
    use SeedsIntegrations;

    public function test_the_token_form_opens_in_the_dialog_and_a_token_goes_on_to_the_repositories_there(): void
    {
        $this->fakeSecrets();
        $this->fakeGithub();

        $this->actor();

        $next = route('projects.add.github.repositories', absolute: false);

        $this->get(route('projects.add.github.token'))->assertInertia(fn (AssertableInertia $page) => $page
            ->component('dialog/Index')
            ->where('dialog.title', __('projects.add_project_dialog.title'))
            ->where('layout.title', GithubTokenData::title())
            ->where('layout.back.href', route('projects.add.github').'?back=1')
            ->where('token.tokenLabel', __('integrations.pages.setups.github_token.token_label'))
            ->where('repositoriesHref', $next));

        $this->post(route('setup.connect.github.account.store'), [
            'token' => 'a-pasted-fake-token',
            'next' => $next,
        ])
            ->assertRedirect(route('projects.add.github.repositories'));
    }
}
