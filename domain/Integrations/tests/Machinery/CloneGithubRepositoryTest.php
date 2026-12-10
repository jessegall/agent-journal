<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Machinery;

use Domain\Integrations\Enums\GithubImportStatus;
use Domain\Integrations\Jobs\CloneGithubRepository;
use Domain\Integrations\Tests\Fixtures\IntegrationFixtureBuilder;
use Domain\Integrations\Tests\TestCase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\Support\RefreshHookDatabase;

/**
 * The clone worker waits while the agent daemon holds no folder for the clone, and fails the clone when GitHub no
 * longer gives the owner the picked repository, never starting the folder manager.
 */
#[TestsMachinery(CloneGithubRepository::class)]
final class CloneGithubRepositoryTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_clone_whose_folder_is_not_bound_yet_keeps_waiting(): void
    {
        Queue::fake();
        $import = $this->journal->owner()->fixtures(IntegrationFixtureBuilder::class)->githubAccount('Owner')->githubImport('Owner');
        Http::fake();

        $this->app->call([new CloneGithubRepository($import->id), 'handle']);

        $this->assertSame(GithubImportStatus::Waiting, $import->refresh()->status);
        Http::assertNothingSent();
    }

    public function test_a_repository_github_no_longer_gives_the_owner_fails_the_clone(): void
    {
        Queue::fake();
        $import = $this->journal->owner()->fixtures(IntegrationFixtureBuilder::class)->githubAccount('Owner')->githubImport('Owner');
        $this->journal->exportFolders(['clone-shop' => '/srv/journal/project-checkouts/clone-shop']);
        Http::fake(['api.github.com/repos/*' => Http::response(['message' => 'Not Found'], 401)]);

        $this->app->call([new CloneGithubRepository($import->id), 'handle']);

        $import->refresh();
        $this->assertSame([GithubImportStatus::Failed, 'github_refused'], [$import->status, $import->failure]);
    }
}
