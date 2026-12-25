<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Commands;

use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Integrations\Commands\ChooseChatGithubAccount\ChooseChatGithubAccountCommand;
use Domain\Integrations\Commands\RemoveChatGithubAccounts\RemoveChatGithubAccountsCommand;
use Domain\Integrations\Models\ChatAccount;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(RemoveChatGithubAccountsCommand::class)]
final class RemoveChatGithubAccountsTest extends EngineTestCase
{
    use SeedsIntegrations;

    public function test_every_chat_leaves_the_accounts_of_the_owner_and_keeps_those_of_others(): void
    {
        $this->fakeSecrets();
        $this->fakeGithub();

        [$chatIds, $ownerIds] = [[], []];

        foreach (['gone', 'stays'] as $name) {
            $owner = $this->actor();
            $account = $this->connectedAccount($owner);
            $chatIds[$name] = $this->domain(InboxesApi::class)->createFor($owner, 'Work', [$owner])->id;

            $this->dispatch(new ChooseChatGithubAccountCommand($account->id, $chatIds[$name]));

            $ownerIds[$name] = $owner->actorId();
        }

        $this->dispatch(new RemoveChatGithubAccountsCommand($ownerIds['gone']));

        $this->assertFalse(ChatAccount::query()->forChat($chatIds['gone'])->exists());
        $this->assertTrue(ChatAccount::query()->forChat($chatIds['stays'])->exists());
    }
}
