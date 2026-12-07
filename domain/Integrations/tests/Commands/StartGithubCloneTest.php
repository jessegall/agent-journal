<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Commands;

use App\Bus\Enums\CommandEntry;
use Domain\Integrations\Commands\FailGithubClone\FailGithubCloneCommand;
use Domain\Integrations\Commands\StartGithubClone\StartGithubCloneCommand;
use Domain\Integrations\Enums\GithubImportStatus;
use Domain\Integrations\Exceptions\GithubImportRefused;
use Domain\Integrations\Tests\Fixtures\IntegrationFixtureBuilder;
use Domain\Integrations\Tests\TestCase;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;

#[TestsCommand(StartGithubCloneCommand::class)]
final class StartGithubCloneTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_the_clone_starts_admitting_only_its_credentials_digest(): void
    {
        Queue::fake();
        $import = $this->journal->owner()->fixtures(IntegrationFixtureBuilder::class)->githubAccount('Owner')->githubImport('Owner');

        $this->journal->runAtTrustedEntry(
            CommandEntry::DriverWorker,
            'repository clone',
            new StartGithubCloneCommand($import->id, 'digest-1'),
        );

        $this->assertSame([GithubImportStatus::Cloning, 'digest-1'], [$import->refresh()->status, $import->credential_digest]);
    }

    public function test_an_ended_clone_is_refused(): void
    {
        Queue::fake();
        $import = $this->journal->owner()->fixtures(IntegrationFixtureBuilder::class)->githubAccount('Owner')->githubImport('Owner');
        $this->journal->runAtTrustedEntry(
            CommandEntry::DriverWorker,
            'repository clone',
            new FailGithubCloneCommand($import->id, 'clone_failed'),
        );

        $this->expectExceptionObject(GithubImportRefused::ended($import->id));

        $this->journal->runAtTrustedEntry(
            CommandEntry::DriverWorker,
            'repository clone',
            new StartGithubCloneCommand($import->id, 'digest-1'),
        );
    }
}
