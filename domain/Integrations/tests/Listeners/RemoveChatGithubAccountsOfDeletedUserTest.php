<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Listeners;

use App\Events\ActorLeft;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Integrations\Commands\ChooseChatGithubAccount\ChooseChatGithubAccountCommand;
use Domain\Integrations\Listeners\RemoveChatGithubAccountsOfDeletedUser;
use Domain\Integrations\Models\ChatGithubAccount;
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

        $this->dispatch(new ChooseChatGithubAccountCommand($account->id, $chatId));

        $left = new ActorLeft($owner->actorId(), $this->newActor()->actorId());

        $this->app->make(RemoveChatGithubAccountsOfDeletedUser::class)->handle($left);

        $this->assertFalse(ChatGithubAccount::query()->forChat($chatId)->exists());
    }
}
