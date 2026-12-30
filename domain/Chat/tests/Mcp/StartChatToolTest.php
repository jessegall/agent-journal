<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Mcp;

use App\Drivers\Codex\CodexAccountProvider;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Drivers\Accounts\Commands\ShareAccount\ShareAccountCommand;
use App\Engine\Drivers\Dto\AgentChoice;
use App\Engine\Drivers\Exceptions\AgentChoiceRefused;
use App\Engine\Options\Some;
use App\Mcp\JournalServer;
use Domain\Chat\Commands\StartChat\StartChatCommand;
use Domain\Chat\Data\StartChatData;
use Domain\Chat\Marks\StartedChatMark;
use Domain\Chat\Mcp\Tools\StartChatTool;
use Domain\Chat\Models\ChatMark;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Data\StartedConversationData;
use Domain\Core\Agents\Dto\OnServer;
use Domain\Core\Agents\Jobs\DeliverMessage;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Events\InboxMemberRemoved;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(StartChatTool::class)]
final class StartChatToolTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsAccounts;
    use SeedsInbox;

    private const array CHAT = [
        'title' => 'Fix the login',
        'message' => 'The login page answers 500. Find out why.',
    ];

    public function test_an_agent_starts_a_chat_between_its_user_and_a_new_agent_and_is_not_in_it(): void
    {
        $user = $this->actor();
        $first = $this->conversation();
        $agent = $this->agentIn($first);

        $this->recordEvents();

        $this->asActor($agent, function () use ($agent, $first): void {
            $this->workInRun($agent, $first->inbox->id);

            JournalServer::tool(StartChatTool::class, self::CHAT)->assertHasNoErrors();
        });

        $this->assertNotRaised(InboxMemberRemoved::class);

        $started = Agent::query()->where('actor_id', '!=', $agent->actorId())->sole();
        $inboxes = $this->domain(InboxesApi::class);
        $message = $inboxes->findMessages(MessageFilters::all()->last(5))->values()->firstOrFail();
        $filters = InboxFilters::all()->withMembers()->only($message->inboxId);
        $chat = $inboxes->findMany($filters)[$message->inboxId];

        $this->assertEqualsCanonicalizing(
            [$user->actorId(), $started->actor_id],
            $chat->memberActorIds(),
        );

        $this->assertSame(self::CHAT['message'], $message->body);
        $this->assertSame($agent->actorId(), $message->actorId);

        $mark = ChatMark::query()->inInbox($first->inbox->id)->where('mark_key', StartedChatMark::KEY)->sole();

        $this->assertSame($message->inboxId, $mark->openedRecord()->get()->id);
        $this->assertSame('gpt-6-luna', $started->model->value);
    }

    public function test_a_chat_start_with_nothing_remembered_stays_under_the_limit_of_the_tool(): void
    {
        $this->actor();

        $first = $this->conversation();
        $agent = $this->agentIn($first);

        $this->asActor($agent, function () use ($agent, $first): void {
            $this->workInRun($agent, $first->inbox->id);

            Queue::fake();

            $this->forgetSharedServices();

            JournalServer::tool(StartChatTool::class, self::CHAT)->assertHasNoErrors();
        });

        // The first turn of the new agent runs on a worker, so its queries are not those of this call.
        Queue::assertPushed(DeliverMessage::class);
    }

    public function test_member_selection_reads_users_once_for_one_or_many_members(): void
    {
        $user = $this->actor();
        $agent = $this->agentIn($this->conversation());
        $others = array_map(fn (): Actor => $this->newActor(), range(1, 8));
        $one = $this->openInbox('One', [$user, $agent]);
        $many = $this->openInbox('Many', [$user, ...$others, $agent]);

        $count = function (string $inboxId) use ($agent): int {
            $this->workInRun($agent, $inboxId);

            $this->forgetSharedServices();

            $data = new StartChatData(self::CHAT['title'], self::CHAT['message']);
            $command = new StartChatCommand($inboxId, $data);

            return count($this->queriesOn('users', fn () => $this->asActor(
                $agent,
                fn () => $this->dispatch($command),
            )));
        };

        $this->assertSame($count($one->id), $count($many->id));
    }

    public function test_the_first_eligible_user_is_chosen_before_an_earlier_ineligible_user(): void
    {
        $owner = $this->actor();
        $agent = $this->agentIn($this->conversation());
        $accountId = $this->domain(AgentsApi::class)->findFirst(AgentFilters::forActors($agent->actorId()))->get()->accountId;

        $this->dispatch(new ShareAccountCommand($accountId, false));

        $other = $this->newActor();
        $inbox = $this->openInbox('Many', [$other, $owner, $agent]);

        $this->workInRun($agent, $inbox->id);

        $data = new StartChatData(self::CHAT['title'], self::CHAT['message']);
        $command = new StartChatCommand($inbox->id, $data);

        $started = $this->asActor($agent, fn () => $this->dispatch($command));
        $filters = InboxFilters::all()->withMembers()->only($started->inbox->id);
        $members = $this->domain(InboxesApi::class)->findMany($filters)->sole()->memberActorIds();

        $this->assertContains($owner->actorId(), $members);
        $this->assertNotContains($other->actorId(), $members);
    }

    public function test_the_first_user_is_the_fallback_when_none_may_use_the_starting_account(): void
    {
        $this->actor();

        $agent = $this->agentIn($this->conversation());
        $accountId = $this->domain(AgentsApi::class)->findFirst(AgentFilters::forActors($agent->actorId()))->get()->accountId;

        $this->dispatch(new ShareAccountCommand($accountId, false));

        $other = $this->newActor();

        $this->asActor($other, fn (): string => $this->codexAccount('Other'));

        $inbox = $this->openInbox('Other', [$other, $agent]);

        $this->workInRun($agent, $inbox->id);

        $data = new StartChatData(self::CHAT['title'], self::CHAT['message']);
        $command = new StartChatCommand($inbox->id, $data);

        $started = $this->asActor($agent, fn () => $this->dispatch($command));
        $filters = InboxFilters::all()->withMembers()->only($started->inbox->id);
        $members = $this->domain(InboxesApi::class)->findMany($filters)->sole()->memberActorIds();

        $this->assertContains($other->actorId(), $members);
    }

    public function test_the_same_call_under_one_key_gives_back_the_first_chat_and_writes_nothing_more(): void
    {
        $this->actor();

        $first = $this->conversation();
        $agent = $this->agentIn($first);

        $this->recordEvents();

        $this->asActor($agent, function () use ($agent, $first): void {
            $this->workInRun($agent, $first->inbox->id);

            $call = [
                ...self::CHAT,
                'requestKey' => 'review-of-the-routes',
            ];

            JournalServer::tool(StartChatTool::class, $call)->assertHasNoErrors();
            JournalServer::tool(StartChatTool::class, $call)->assertHasNoErrors();

            JournalServer::tool(StartChatTool::class, [
                ...$call,
                'title' => 'Another one',
            ])->assertHasErrors();
        });

        $this->assertSame(2, Agent::query()->count());
        $this->assertDatabaseCount('messages', 1);
        $this->assertDatabaseCount('chat_start_receipts', 1);
    }

    public function test_an_effort_the_provider_does_not_have_is_refused_with_those_it_has(): void
    {
        $this->actor();

        $first = $this->conversation();
        $agent = $this->agentIn($first);

        $this->asActor($agent, function () use ($agent, $first): void {
            $this->workInRun($agent, $first->inbox->id);

            $refused = AgentChoiceRefused::unknownEffort('huge', new CodexAccountProvider()->models()->effortKeys());

            JournalServer::tool(StartChatTool::class, [
                ...self::CHAT,
                'effort' => 'huge',
            ])
                ->assertHasErrors([$refused->getMessage()]);
        });

        $this->assertSame(1, Agent::query()->count());
    }

    public function test_a_model_no_driver_runs_is_refused_with_those_of_the_drivers_the_user_has(): void
    {
        $this->actor();

        $first = $this->conversation();
        $agent = $this->agentIn($first);

        $this->asActor($agent, function () use ($agent, $first): void {
            $this->workInRun($agent, $first->inbox->id);

            $refused = AgentChoiceRefused::unknownModel('gemini', new CodexAccountProvider()->models()->keys());

            JournalServer::tool(StartChatTool::class, [
                ...self::CHAT,
                'model' => 'gemini',
            ])
                ->assertHasErrors([$refused->getMessage()]);
        });
    }

    public function test_a_project_nobody_offers_is_refused_before_there_is_a_chat_or_an_agent(): void
    {
        $this->actor();

        $first = $this->conversation();
        $agent = $this->agentIn($first);

        $this->asActor($agent, function () use ($agent, $first): void {
            $this->workInRun($agent, $first->inbox->id);

            JournalServer::tool(StartChatTool::class, [
                ...self::CHAT,
                'project' => 'none',
            ])
                ->assertHasErrors([__('chat.chat_start_refused.unknown_project')]);
        });

        $this->assertSame(1, Agent::query()->count());
        $this->assertCount(1, $this->domain(InboxesApi::class)->findMany(InboxFilters::all()->limit(5)));
    }

    public function test_an_agent_in_a_chat_without_a_user_such_as_a_child_is_refused(): void
    {
        $this->actor();

        $parent = $this->agentIn($this->conversation());
        $child = $this->agentIn($this->conversation());
        $inbox = $this->openInbox('Route review', [$parent, $child]);

        $this->asActor($child, function () use ($child, $inbox): void {
            $this->workInRun($child, $inbox->id);

            JournalServer::tool(StartChatTool::class, self::CHAT)->assertHasErrors([
                __('chat.chat_start_refused.without_user'),
            ]);
        });

        $this->assertSame(2, Agent::query()->count());
    }

    /**
     * A chat of the user with an agent of its own.
     */
    private function conversation(): StartedConversationData
    {
        return $this->domain(AgentsApi::class)->start(
            new OnServer(),
            new AgentChoice(new CodexAccountProvider(), 'gpt-6-luna', 'high'),
            'Talk',
            new Some($this->codexAccount('Work')),
        )->conversation();
    }

    /**
     * @param  StartedConversationData  $conversation
     * @return Actor
     */
    private function agentIn(StartedConversationData $conversation): Actor
    {
        return $this->app->make(ActorResolver::class)->actorOf($conversation->agentActorId);
    }
}
