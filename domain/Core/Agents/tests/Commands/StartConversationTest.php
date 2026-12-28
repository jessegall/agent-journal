<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Commands;

use App\Drivers\Claude;
use App\Drivers\Claude\StreamJsonDriver;
use App\Drivers\Codex;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Drivers\Accounts\Exceptions\AccountRefused;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Commands\StartConversation\StartConversationCommand;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Data\StartConversationData;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(StartConversationCommand::class)]
final class StartConversationTest extends EngineTestCase
{
    use SeedsAccounts;

    /**
     * A name chosen from the two lists of names.
     */
    private const string FIRST_AND_LAST_NAME = '/^\w+ \w+$/';

    public function test_a_conversation_is_a_new_agent_and_an_inbox_of_the_two(): void
    {
        $user = $this->actor();

        $conversation = $this->dispatch(new StartConversationCommand($this->accountId(), $this->conversationData()));

        $members = $this->domain(InboxesApi::class)
            ->findMany(InboxFilters::all()->withMembers()->only($conversation->inbox->id))
            ->sole()
            ->memberActorIds();

        $this->assertEqualsCanonicalizing([$user->actorId(), $conversation->agentActorId], $members);

        $haystack = $this->domain(AgentsApi::class)->findMany(AgentFilters::forActors($conversation->agentActorId));

        $this->assertCount(
            1,
            $haystack,
        );

        $this->assertSame('Ada', $this->app->make(ActorResolver::class)->actorOf($conversation->agentActorId)->name());
    }

    public function test_an_agent_without_a_name_is_named_by_its_number_and_a_local_one_says_so(): void
    {
        $this->actor();

        $local = $this->dispatch(
            new StartConversationCommand($this->accountId(), $this->nameless(Claude\TerminalDriver::class)),
        );

        $held = $this->dispatch(
            new StartConversationCommand($this->codexAccount('Held'), $this->nameless(Codex\AppServerDriver::class)),
        );

        $localAgent = $this->domain(AgentsApi::class)->findMany(AgentFilters::forActors($local->agentActorId))->sole();
        $heldAgent = $this->domain(AgentsApi::class)->findMany(AgentFilters::forActors($held->agentActorId))->sole();

        $this->assertMatchesRegularExpression(self::FIRST_AND_LAST_NAME, $localAgent->name);
        $this->assertMatchesRegularExpression(self::FIRST_AND_LAST_NAME, $heldAgent->name);
        $this->assertNotSame($localAgent->name, $heldAgent->name);

        $this->assertTrue(Agent::query()->findOrFail($localAgent->id)->isLocal());
        $this->assertFalse(Agent::query()->findOrFail($heldAgent->id)->isLocal());
    }

    public function test_an_unknown_account_is_refused_and_starts_nothing(): void
    {
        $user = $this->actor();

        $this->assertThrows(
            fn () => $this->dispatch(
                new StartConversationCommand('01ARZ3NDEKTSV4RRFFQ69G5FAV', $this->conversationData()),
            ),
            ModelNotFoundException::class,
        );

        $this->assertCount(0, $this->domain(InboxesApi::class)->findMany(InboxFilters::forActor($user)));
        $this->assertDatabaseCount('agents', 0);
    }

    public function test_an_account_of_another_user_is_refused_and_starts_nothing(): void
    {
        $accountId = $this->accountId();
        $user = $this->actor();

        $this->assertThrows(
            fn () => $this->dispatch(new StartConversationCommand($accountId, $this->conversationData())),
            AccountRefused::class,
        );

        $this->assertCount(0, $this->domain(InboxesApi::class)->findMany(InboxFilters::forActor($user)));
        $this->assertDatabaseCount('agents', 0);
    }

    public function test_a_driver_of_another_provider_than_the_account_starts_nothing(): void
    {
        $user = $this->actor();
        $accountId = $this->accountId();

        $this->assertThrows(
            fn () => $this->dispatch(
                new StartConversationCommand($accountId, $this->nameless(Codex\AppServerDriver::class)),
            ),
            AccountRefused::class,
        );

        $this->assertCount(0, $this->domain(InboxesApi::class)->findMany(InboxFilters::forActor($user)));
        $this->assertDatabaseCount('agents', 0);
    }

    /**
     * A conversation labelled Talk with an agent that has no name.
     */
    private function nameless(string $driver = StreamJsonDriver::class): StartConversationData
    {
        $agent = CreateAgentData::new(
            $driver,
            $driver === Codex\AppServerDriver::class ? 'gpt-6-luna' : 'haiku',
            'low',
        );

        return StartConversationData::new('Talk', $agent);
    }

    /**
     * A conversation labelled Talk with an agent named Ada.
     */
    private function conversationData(): StartConversationData
    {
        return StartConversationData::new('Talk', CreateAgentData::new(StreamJsonDriver::class, 'haiku', 'low', 'Ada'));
    }
}
