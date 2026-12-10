<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Commands;

use Domain\Integrations\Commands\CancelGithubClone\CancelGithubCloneCommand;
use Domain\Integrations\Enums\GithubImportStatus;
use Domain\Integrations\Tests\Fixtures\IntegrationFixtureBuilder;
use Domain\Integrations\Tests\TestCase;
use Illuminate\Support\Facades\Queue;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;

#[TestsCommand(CancelGithubCloneCommand::class)]
final class CancelGithubCloneTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_stopping_the_clone_revokes_its_relay_credential(): void
    {
        Queue::fake();
        $import = $this->journal->owner()->fixtures(IntegrationFixtureBuilder::class)
            ->githubAccount('Owner')->githubImport('Owner', credential: 'one-use');

        $this->journal->asOwner(new CancelGithubCloneCommand($import->id));

        $this->assertSame(GithubImportStatus::Cancelled, $import->refresh()->status);
        $this->assertNull($import->credential_digest);
    }
}
