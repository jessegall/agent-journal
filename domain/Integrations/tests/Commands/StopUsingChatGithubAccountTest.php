<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Commands;

use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Integrations\Commands\ChooseChatGithubAccount\ChooseChatGithubAccountCommand;
use Domain\Integrations\Commands\StopUsingChatGithubAccount\StopUsingChatGithubAccountCommand;
use Domain\Integrations\Models\ChatAccount;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(StopUsingChatGithubAccountCommand::class)]
final class StopUsingChatGithubAccountTest extends EngineTestCase
{
    use SeedsIntegrations;

    public function test_a_chat_leaves_the_account_it_uses_and_keeps_another_one(): void
    {
        $this->fakeSecrets();
        $this->fakeGithub();

        $owner = $this->actor();
        $used = $this->connectedAccount($owner);
        $unused = $this->namedAccount($owner, 'Work', self::FAKE_TOKEN);
        $chatId = $this->domain(InboxesApi::class)->createFor($owner, 'Work', [$owner])->id;

        $this->dispatch(new ChooseChatGithubAccountCommand($used->id, $chatId));
        $this->dispatch(new StopUsingChatGithubAccountCommand($unused->id, $chatId));

        $this->assertTrue(ChatAccount::query()->forChat($chatId)->turnedOn()->exists());

        $this->dispatch(new StopUsingChatGithubAccountCommand($used->id, $chatId));

        $this->assertFalse(ChatAccount::query()->forChat($chatId)->turnedOn()->exists());
        $this->assertTrue(ChatAccount::query()->forChat($chatId)->forAccount($used->id)->exists());
    }
}
