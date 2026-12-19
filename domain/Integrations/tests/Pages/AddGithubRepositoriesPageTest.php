<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Pages;

use App\Engine\Testing\Attributes\PageTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Integrations\Http\Pages\AddProject\AddGithubRepositoriesPage;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia;

#[PageTest(AddGithubRepositoriesPage::class)]
final class AddGithubRepositoriesPageTest extends EngineTestCase
{
    use SeedsIntegrations;

    public function test_the_repositories_load_in_the_dialog_after_it_shows(): void
    {
        $this->fakeSecrets();

        Http::fake(['api.github.com/user/repos*' => Http::response([
            [
                'full_name' => self::READABLE_REPOSITORY,
                'private' => false,
                'updated_at' => '2026-12-11T10:00:00Z',
            ],
        ])]);

        $this->fakeGithub();

        $account = $this->connectedAccount($this->actor());

        $this->withSession(['setup.github' => [
            'accountId' => $account->id,
            'importId' => null,
        ]])
            ->get(route('projects.add.github.repositories'))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('dialog/Index')
                ->where('dialog.title', __('projects.add_project_dialog.title'))
                ->where('body.path', 'components/setups/GithubRepositoriesStep')
                ->where('layout.line', str_ends_with(?, self::FAKE_LOGIN))
                ->where('previewHref', route('projects.add.github.preview'))
                ->missing('listing')
                ->loadDeferredProps(fn (AssertableInertia $deferred) => $deferred
                    ->where('listing.repositories.0.fullName', self::READABLE_REPOSITORY)));
    }
}
