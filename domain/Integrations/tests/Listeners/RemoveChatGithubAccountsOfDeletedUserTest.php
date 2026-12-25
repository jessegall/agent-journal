<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Listeners;

use App\Events\ActorLeft;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Integrations\Commands\SetChatAccount\SetChatAccountCommand;
use Domain\Integrations\Data\SetChatAccountData;
use Domain\Integrations\Enums\ChatAccountAccess;
use Domain\Integrations\Listeners\RemoveChatGithubAccountsOfDeletedUser;
use Domain\Integrations\Models\ChatAccount;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Tests\Support\Attributes\ListenerTest;
use Tests\Support\EngineTestCase;

#[ListenerTest(RemoveChatGithubAccountsOfDeletedUser::class)]
final class RemoveChatGithubAccountsOfDeletedUserTest extends EngineTestCase
{
    use SeedsIntegrations;

    public function test_a_chat_leaves_the_account_of_a_user_that_was_deleted(): void
    {
        $this->fakeSecrets();
        $this->fakeGithub();

        $owner = $this->actor();
        $account = $this->connectedAccount($owner);
        $chatId = $this->domain(InboxesApi::class)->createFor($owner, 'Work', [$owner])->id;

        $this->dispatch(new SetChatAccountCommand($account->id, SetChatAccountData::new($chatId, ChatAccountAccess::All)));

        $left = new ActorLeft($owner->actorId(), $this->newActor()->actorId());

        $this->app->make(RemoveChatGithubAccountsOfDeletedUser::class)->handle($left);

        $this->assertFalse(ChatAccount::query()->forChat($chatId)->exists());
    }
}
