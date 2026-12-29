<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Pages;

use Domain\Integrations\Jobs\ReadFromProvider;
use Domain\Integrations\Http\Pages\Setups\GithubRepositoryPreviewSetupPage;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(GithubRepositoryPreviewSetupPage::class)]
final class GithubRepositoryPreviewSetupPageTest extends EngineTestCase
{
    use SeedsIntegrations;

    public function test_the_chosen_repository_shows_every_branch_and_its_commit_before_it_is_cloned(): void
    {
        $this->fakeSecrets();
        $this->fakeGithub();

        $account = $this->connectedAccount($this->actor());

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
                ->has('branchPicker.branches', self::UNNAMED_BRANCH_COUNT + 3)
                ->where('branchPicker.branches', $this->offersSecondBranch(...))
                ->where('confirmHref', route('setup.connect.github.repositories.store')));

        $this->assertDatabaseEmpty('repository_imports');
    }

    public function test_the_page_asks_github_nothing_itself_and_shows_that_the_repository_is_read(): void
    {
        $this->fakeSecrets();
        $this->fakeGithub();

        $account = $this->connectedAccount($this->actor());
        $sent = Http::recorded()->count();

        Queue::fake([ReadFromProvider::class]);

        $this->withSession(['setup.github' => [
            'accountId' => $account->id,
            'importId' => null,
        ]])
            ->get(route('setup.connect.github.repositories.preview', ['repository' => self::READABLE_REPOSITORY]))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('preview', null)
                ->where('branchPicker.isPending', true)
                ->where('branchPicker.branches', []));

        $this->assertCount($sent, Http::recorded());

        Queue::assertPushed(ReadFromProvider::class, 2);
    }

    /**
     * Whether the branch past the first hundred is offered with its commit.
     *
     * @param  Collection<int, array<string, string>>  $branches
     * @return bool
     */
    private function offersSecondBranch(Collection $branches): bool
    {
        $other = $branches->firstWhere('name', self::SECOND_BRANCH);

        return $other['commit'] === self::SECOND_COMMIT;
    }
}
