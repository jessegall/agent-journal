<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Commands;

use Domain\Integrations\Commands\RefuseProjectGithubAccount\RefuseProjectGithubAccountCommand;
use Domain\Integrations\Commands\ChooseProjectGithubAccount\ChooseProjectGithubAccountCommand;
use Domain\Integrations\Models\ProjectGithubAccount;
use Domain\Integrations\Enums\CheckRefusal;
use Domain\Integrations\Events\ProjectGithubAccountRefused;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RefuseProjectGithubAccountCommand::class)]
final class RefuseProjectGithubAccountTest extends EngineTestCase
{
    use SeedsIntegrations;

    public function test_the_project_keeps_its_account_and_why_another_was_refused(): void
    {
        $projectId = $this->failedImport()->projectId->get();
        $second = $this->namedAccount($this->current()->actor(), 'Build checker', 'a-second-fake-token');

        $this->recordEvents();

        $reason = CheckRefusal::Unreachable;

        $this->dispatch(new ChooseProjectGithubAccountCommand($second->id, $projectId));
        $choice = ProjectGithubAccount::query()->forProject($projectId)->sole()->choice_id->get();
        $this->dispatch(new RefuseProjectGithubAccountCommand($second->id, $projectId, $reason, $choice));

        $this->assertDatabaseHas('project_github_accounts', [
            'project_id' => $projectId,
            'refusal' => $reason->value,
        ]);
        $this->assertDatabaseMissing('project_github_accounts', ['account_id' => $second->id]);
        $this->assertRaised(ProjectGithubAccountRefused::class);
    }
}
