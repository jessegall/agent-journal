<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Commands;

use Domain\Integrations\Commands\HoldGithubCredential\HoldGithubCredentialCommand;
use Domain\Integrations\Tests\Fixtures\IntegrationFixtureBuilder;
use Domain\Integrations\Tests\TestCase;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;

#[TestsCommand(HoldGithubCredentialCommand::class)]
final class HoldGithubCredentialTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_the_named_owners_account_holds_the_credential_whoever_runs_it(): void
    {
        $integrations = $this->journal->owner()->fixtures(IntegrationFixtureBuilder::class);
        $owner = $this->journal->actorCalled('Owner');

        $accountId = $this->journal->run(new HoldGithubCredentialCommand($owner, $integrations->sealed('Owner', 'octo-owner')))->get()->id;

        $this->assertSame($accountId, $integrations->githubAccountOf('Owner')->id);
    }

    public function test_a_second_credential_replaces_the_first_on_the_same_account(): void
    {
        $integrations = $this->journal->owner()->fixtures(IntegrationFixtureBuilder::class)->githubAccount('Owner', 'octo-owner');
        $first = $integrations->githubAccountOf('Owner');
        $replacement = $integrations->sealed('Owner', 'octo-owner');

        $this->journal->run(new HoldGithubCredentialCommand($this->journal->actorCalled('Owner'), $replacement));

        $account = $integrations->githubAccountOf('Owner');
        $this->assertSame([$first->id, $replacement->reference], [$account->id, $account->credential_ref]);
    }
}
