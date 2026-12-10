<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Commands;

use Domain\Integrations\Commands\ImportGithubRepository\ImportGithubRepositoryCommand;
use Domain\Integrations\Enums\GithubImportStatus;
use Domain\Integrations\Exceptions\IntegrationNotConnected;
use Domain\Integrations\Jobs\CloneGithubRepository;
use Domain\Integrations\Models\GithubImport;
use Domain\Integrations\Tests\Fixtures\IntegrationFixtureBuilder;
use Domain\Integrations\Tests\TestCase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Queue;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;

#[TestsCommand(ImportGithubRepositoryCommand::class)]
final class ImportGithubRepositoryTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_picked_repository_requests_its_managed_folder_and_queues_its_clone(): void
    {
        Queue::fake();
        $this->journal->owner()->fixtures(IntegrationFixtureBuilder::class)->githubAccount('Owner');

        $first = $this->journal->asOwner(new ImportGithubRepositoryCommand('9000', 'octo-owner/shop'))->get()->id;
        $second = $this->journal->asOwner(new ImportGithubRepositoryCommand('9000', 'octo-owner/shop'))->get()->id;

        $imports = GithubImport::query()->acrossActors()->whereKey([$first, $second])->orderBy('export_id')->get();
        $this->assertSame(['clone-shop', 'clone-shop-2'], $imports->pluck('export_id')->all());
        $this->assertSame([GithubImportStatus::Waiting, 'octo-owner/shop'], [$imports[0]->status, $imports[0]->full_name]);
        $managed = File::lines(base_path((string) config('project-exports.managed')))->filter()->values()->all();
        $this->assertSame(['clone-shop', 'clone-shop-2'], $managed);
        Queue::assertPushed(CloneGithubRepository::class, 2);
    }

    public function test_without_a_connected_account_nothing_is_requested_for(): void
    {
        Queue::fake();
        $this->journal->owner();

        $this->expectException(IntegrationNotConnected::class);

        $this->journal->asOwner(new ImportGithubRepositoryCommand('9000', 'octo-owner/shop'));
    }
}
