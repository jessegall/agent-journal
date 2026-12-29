<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Commands;

use Domain\Integrations\Commands\KeepProjectGithubAccount\KeepProjectGithubAccountCommand;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(KeepProjectGithubAccountCommand::class)]
final class KeepProjectGithubAccountTest extends EngineTestCase
{
    use SeedsIntegrations;

    public function test_the_project_gets_the_account(): void
    {
        $projectId = $this->failedImport()->projectId->get();
        $second = $this->namedAccount($this->current()->actor(), 'Build checker', 'a-second-fake-token');

        $this->dispatch(new KeepProjectGithubAccountCommand($second->id, $projectId, self::READABLE_REPOSITORY));

        $this->assertDatabaseHas('project_github_accounts', [
            'project_id' => $projectId,
            'account_id' => $second->id,
        ]);
    }
}
