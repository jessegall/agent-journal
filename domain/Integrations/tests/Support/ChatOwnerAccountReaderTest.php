<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\AddRunSubjects\AddRunSubjectsCommand;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use Domain\Core\Agents\Contracts\UserChats;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Integrations\Enums\IntegrationReach;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Policies\IntegrationAccountPolicy;
use Domain\Integrations\Support\ChatOwnerAccountReader;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ChatOwnerAccountReader::class)]
final class ChatOwnerAccountReaderTest extends EngineTestCase
{
    use SeedsInbox;
    use SeedsProposals;

    public function test_an_integration_of_this_chat_is_used_by_who_is_in_it_and_by_a_child_whose_work_shows_there(): void
    {
        $account = $this->approvedIntegration(IntegrationReach::OneChat);
        $elsewhere = $this->agentInAnotherChat();

        $this->workInRun($this->agent, $this->chatId);

        $this->assertTrue($this->isUsable($this->agent, $account));
        $this->assertFalse($this->isUsable($elsewhere, $account));

        $chats = $this->createStub(UserChats::class);

        $chats->method('shownFor')->willReturn(Option::fromValue($this->chatId));
        $chats->method('userIn')->willReturnCallback(fn (string $chatId): Option => $chatId === $this->chatId
            ? new Some($this->user->actorId())
            : new None());

        $this->app->instance(UserChats::class, $chats);
        $this->forgetSharedServices();

        $this->assertTrue($this->isUsable($elsewhere, $account));
    }

    public function test_an_integration_of_all_chats_is_used_in_each_chat_of_its_owner(): void
    {
        $account = $this->approvedIntegration(IntegrationReach::AllChats);

        $this->assertTrue($this->isUsable($this->agentInAnotherChat(), $account));
        $this->assertFalse($this->isUsable($this->newActor(), $account));
    }

    public function test_an_agent_that_runs_nothing_counts_for_its_last_turn_and_gets_nothing_before_its_first(): void
    {
        $account = $this->approvedIntegration(IntegrationReach::AllChats);
        $agent = $this->newActor();
        $garden = $this->openInbox('Garden', [$this->user, $agent]);

        $this->assertFalse($this->isUsable($agent, $account));

        $run = $this->workInRun($agent, $garden->id);
        $this->dispatch(new EndDriverRunCommand($run->id));

        $this->assertTrue($this->isUsable($agent, $account));
    }

    public function test_a_turn_uses_only_what_every_chat_that_reached_it_allows(): void
    {
        $account = $this->approvedIntegration(IntegrationReach::OneChat);
        $inboxes = $this->domain(InboxesApi::class);
        $shared = $inboxes->createFor($this->user, 'Shared', [$this->user, $this->newActor(), $this->agent]);
        $run = $this->workInRun($this->agent, $this->chatId);

        $this->assertTrue($this->isUsable($this->agent, $account));

        $this->dispatch(new AddRunSubjectsCommand($run->id, [InboxSubject::of($shared->id)]));

        $this->assertFalse($this->isUsable($this->agent, $account));
    }

    public function test_a_turn_in_one_chat_does_not_use_what_another_chat_of_the_agent_allows(): void
    {
        $account = $this->approvedIntegration(IntegrationReach::OneChat);
        $other = $this->domain(InboxesApi::class)->createFor($this->user, 'Garden', [$this->user, $this->agent]);

        $this->workInRun($this->agent, $other->id);

        $this->assertFalse($this->isUsable($this->agent, $account));
    }

    /**
     * An agent that shares another chat with the same user.
     */
    private function agentInAnotherChat(): Actor
    {
        $agent = $this->newActor();

        $garden = $this->openInbox('Garden', [$this->user, $agent]);

        $this->workInRun($agent, $garden->id);

        return $agent;
    }

    /**
     * Whether the actor may call the account, which it then also finds in its list.
     */
    private function isUsable(Actor $actor, IntegrationAccount $account): bool
    {
        $isUsable = $this->app->make(IntegrationAccountPolicy::class)->use($actor, $account);
        $found = array_column($this->app->make(ChatOwnerAccountReader::class)->usableNowBy($actor), 'account_id');

        $this->assertSame($isUsable, in_array($account->id, $found, true));

        return $isUsable;
    }
}
