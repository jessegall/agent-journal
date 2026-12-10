<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Commands;

use Domain\Integrations\Commands\FailGithubClone\FailGithubCloneCommand;
use Domain\Integrations\Enums\GithubImportStatus;
use Domain\Integrations\Tests\Fixtures\IntegrationFixtureBuilder;
use Domain\Integrations\Tests\TestCase;
use Illuminate\Support\Facades\Queue;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;

#[TestsCommand(FailGithubCloneCommand::class)]
final class FailGithubCloneTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_failed_clone_keeps_its_reason_and_ends_its_credential(): void
    {
        Queue::fake();
        $integrations = $this->journal->owner()->fixtures(IntegrationFixtureBuilder::class)->githubAccount('Owner');
        $import = $integrations->githubImport('Owner', 'octo-owner/shop', 'one-clone-credential');

        $this->journal->asSystem(new FailGithubCloneCommand($import->id, 'clone_failed'),
            'repository clone',
        );

        $import->refresh();
        $this->assertSame(
            [GithubImportStatus::Failed, 'clone_failed', null],
            [$import->status, $import->failure, $import->credential_digest],
        );
    }
}
