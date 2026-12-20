<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Pages;

use Domain\Integrations\Http\Pages\Setups\GithubRepositoryPreviewSetupPage;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\PageTest;
use Tests\Support\EngineTestCase;

#[PageTest(GithubRepositoryPreviewSetupPage::class)]
final class GithubRepositoryPreviewSetupPageTest extends EngineTestCase
{
    use SeedsIntegrations;

    public function test_the_chosen_repository_shows_its_branch_and_commit_before_it_is_cloned(): void
    {
        $this->fakeSecrets();
        $this->fakeGithub();

        $account = $this->connectedAccount($this->actor());

        Queue::fake();

        $this->withSession(['setup.github' => [
            'accountId' => $account->id,
            'importId' => null,
        ]])
            ->get(route('setup.connect.github.repositories.preview', ['repository' => self::READABLE_REPOSITORY]))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('setups/GithubRepositoryPreview')
                ->where('preview.repository', self::READABLE_REPOSITORY)
                ->where('preview.branch', self::READABLE_BRANCH)
                ->where('preview.commit', self::READABLE_COMMIT)
                ->where('layout.line', __('integrations.pages.setups.github_repository_preview.line', [
                    'branch' => self::READABLE_BRANCH,
                    'commit' => substr(self::READABLE_COMMIT, 0, 7),
                ]))
                ->where('confirmHref', route('setup.connect.github.repositories.store')));

        Queue::assertNothingPushed();
        $this->assertDatabaseEmpty('repository_imports');
    }
}
