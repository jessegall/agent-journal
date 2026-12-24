<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Option;
use Domain\Core\Agents\Contracts\UserChats;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Integrations\Enums\IntegrationReach;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Policies\IntegrationAccountPolicy;
use Domain\Integrations\Support\ChatOwnerAccounts;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(ChatOwnerAccounts::class)]
final class ChatOwnerAccountsTest extends EngineTestCase
{
    use SeedsProposals;

    public function test_an_integration_of_this_chat_is_used_by_who_is_in_it_and_by_a_subagent_whose_work_shows_there(): void
    {
        $account = $this->approvedIntegration(IntegrationReach::OneChat);
        $elsewhere = $this->agentInAnotherChat();

        $this->assertTrue($this->isUsable($this->agent, $account));
        $this->assertFalse($this->isUsable($elsewhere, $account));

        $chats = $this->createStub(UserChats::class);

        $chats->method('shownFor')->willReturn(Option::fromValue($this->chatId));

        $this->app->instance(UserChats::class, $chats);

        $this->assertTrue($this->isUsable($elsewhere, $account));
    }

    public function test_an_integration_of_all_chats_is_used_in_each_chat_of_its_owner(): void
    {
        $account = $this->approvedIntegration(IntegrationReach::AllChats);

        $this->assertTrue($this->isUsable($this->agentInAnotherChat(), $account));
        $this->assertFalse($this->isUsable($this->newActor(), $account));
    }

    /**
     * An agent that shares another chat with the same user.
     */
    private function agentInAnotherChat(): Actor
    {
        $agent = $this->newActor();

        $this->domain(InboxesApi::class)->create(label: 'Garden', members: [$this->user, $agent]);

        return $agent;
    }

    /**
     * Whether the actor may call the account, which it then also finds in its list.
     */
    private function isUsable(Actor $actor, IntegrationAccount $account): bool
    {
        $isUsable = $this->app->make(IntegrationAccountPolicy::class)->use($actor, $account);
        $found = array_column($this->app->make(ChatOwnerAccounts::class)->usableBy($actor), 'account_id');

        $this->assertSame($isUsable, in_array($account->id, $found, true));

        return $isUsable;
    }
}
