<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Commands;

use App\Bus\Enums\CommandEntry;
use App\Resolvers\Projects\ProjectFolderResolver;
use App\Resolvers\Projects\ProjectResolver;
use Domain\Integrations\Commands\FinishGithubClone\FinishGithubCloneCommand;
use Domain\Integrations\Enums\GithubImportStatus;
use Domain\Integrations\Tests\Fixtures\IntegrationFixtureBuilder;
use Domain\Integrations\Tests\TestCase;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;

#[TestsCommand(FinishGithubCloneCommand::class)]
final class FinishGithubCloneTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_the_cloned_folder_is_connected_as_a_project_named_after_the_repository(): void
    {
        Queue::fake();
        $import = $this->journal->owner()->fixtures(IntegrationFixtureBuilder::class)->githubAccount('Owner')
            ->githubImport('Owner', 'octo-owner/shop', 'one-clone-credential');
        $this->journal->exportFolders(['clone-shop' => '/srv/journal/project-checkouts/clone-shop']);

        $this->journal->runAtTrustedEntry(
            CommandEntry::DriverWorker,
            'repository clone',
            new FinishGithubCloneCommand($import->id),
        );

        $this->assertSame([GithubImportStatus::Cloned, null], [$import->refresh()->status, $import->credential_digest]);
        $folder = ProjectFolderResolver::forExport('clone-shop')->optional()->resolve()->getOrElse(null);
        $this->assertNotNull($folder);
        $this->assertSame('shop', ProjectResolver::one($folder->project_id)->resolve()->label);
    }
}
