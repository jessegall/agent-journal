<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Listeners;

use App\Engine\Bus\DeferredDisplays;
use App\Engine\Records\RecordReference;
use App\Http\Live\LiveGroup;
use Domain\Chat\Broadcasts\CardBadgeShown;
use Domain\Chat\Broadcasts\ChildStateShown;
use Domain\Chat\Broadcasts\StartedAgentRowShown;
use Domain\Chat\Events\StartedAgentGone;
use Domain\Chat\Events\StartedAgentGoneEvent;
use Domain\Chat\Events\StartedAgentWorkChanged;
use Domain\Chat\Events\StartedAgentWorkEvent;
use Domain\Chat\Listeners\ShowStartedAgentWork;
use Domain\Core\Agents\Commands\DeleteAgent\DeleteAgentCommand;
use Domain\Core\Agents\Commands\UpdateAgent\UpdateAgentCommand;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Data\DeleteAgentData;
use Domain\Core\Agents\Data\UpdateAgentData;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Core\Inboxes\Models\Inbox;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\ReadsLiveEvents;

#[TestSubject(ShowStartedAgentWork::class)]
final class ShowStartedAgentWorkTest extends EngineTestCase
{
    use ReadsLiveEvents;
    use SeedsAssignments;

    public function test_the_chat_of_a_child_is_read_again_when_it_changes_and_when_it_is_deleted(): void
    {
        [, $child] = $this->assignedFamily();
        $given = $this->domain(AgentsApi::class)->findOrFailById($child->id);
        $origin = InboxSubject::inboxIdOf($given->originSubject->get())->get();

        $this->assertSame([$origin], $this->chatsReadAgainFor(fn () => $this->rename($child)));

        $delete = new DeleteAgentCommand($child->id, DeleteAgentData::new());

        $this->assertSame([$origin], $this->chatsReadAgainFor(fn () => $this->dispatch($delete)));
        Event::assertDispatched(StartedAgentGone::class);
    }

    public function test_a_member_reads_the_states_again_only_for_one_that_is_gone_and_a_reader_for_each_change(): void
    {
        $owner = $this->actingOwner();
        [$parent, , $betweenAgents] = $this->assignedFamily();
        $own = $this->openInbox('Talk', [$owner, $parent])->id;

        $ofOwn = $this->liveEventsOf(route('chats.show', $own), 'childStates');
        $ofOthers = $this->liveEventsOf(route('chats.show', $betweenAgents), 'childStates');

        $this->assertSame([$this->nameAt(StartedAgentGoneEvent::class, $own)], $ofOwn);
        $this->assertSame([$this->nameAt(StartedAgentWorkEvent::class, $betweenAgents)], $ofOthers);
    }

    public function test_the_chat_of_a_child_is_read_again_when_the_agent_that_started_it_is_deleted(): void
    {
        [$parent, $child] = $this->assignedFamily();
        $given = $this->domain(AgentsApi::class)->findOrFailById($child->id);
        $origin = InboxSubject::inboxIdOf($given->originSubject->get())->get();
        $delete = new DeleteAgentCommand($parent->id, DeleteAgentData::new(isForced: true));

        $this->assertSame([$origin], $this->chatsReadAgainFor(fn () => $this->dispatch($delete)));
        Event::assertDispatched(StartedAgentGone::class);
    }

    public function test_no_chat_is_read_again_for_an_agent_nobody_started(): void
    {
        [$parent] = $this->assignedFamily();

        $this->assertSame([], $this->chatsReadAgainFor(fn () => $this->rename($parent)));
    }

    public function test_the_state_of_the_one_child_that_changed_is_sent_and_no_other_is_read(): void
    {
        [, $child] = $this->assignedFamily();

        Event::fake([ChildStateShown::class]);
        DB::enableQueryLog();

        $this->rename($child);

        $states = Event::dispatched(ChildStateShown::class)
            ->map(static fn (array $sent): string => $sent[0]->state->agentId)
            ->all();

        $readsAllMessages = preg_grep('/MAX\("messages"."id"\).*group by/s', array_column(DB::getQueryLog(), 'query'));

        $readLabels = array_filter(
            array_column(DB::getQueryLog(), 'query'),
            str_starts_with(?, 'select "label", "id" from "accounts"'),
        );

        $this->assertSame([$child->id], $states);
        $this->assertCount(1, $readLabels);
        $this->assertLessThanOrEqual(1, count($readsAllMessages));
    }

    public function test_its_row_travels_at_each_change_and_the_badge_only_when_it_began_to_do_something_else(): void
    {
        [, $child] = $this->assignedFamily();

        Event::fake([StartedAgentRowShown::class, CardBadgeShown::class]);
        Cache::flush();

        $this->rename($child);
        $this->rename($child, 'Edith');

        $rows = Event::dispatched(StartedAgentRowShown::class)
            ->map(static fn (array $sent): array => [$sent[0]->item->key, $sent[0]->item->label])
            ->all();

        $this->assertSame([[$child->id, 'Grace'], [$child->id, 'Edith']], $rows);

        Event::assertDispatchedTimes(CardBadgeShown::class, 1);
    }

    public function test_a_batch_shows_only_the_latest_row_of_a_child(): void
    {
        [, $child] = $this->assignedFamily();
        $displays = $this->app->make(DeferredDisplays::class);

        Event::fake([StartedAgentRowShown::class]);

        $displays->gatherFromNow();

        $this->rename($child);
        $this->rename($child, 'Edith');

        Event::assertNotDispatched(StartedAgentRowShown::class);

        $displays->runHeld();
        $displays->runLast();

        Event::assertDispatchedTimes(StartedAgentRowShown::class, 1);
        Event::assertDispatched(
            StartedAgentRowShown::class,
            static fn (StartedAgentRowShown $row): bool => $row->item->key === $child->id && $row->item->label === 'Edith',
        );
    }

    /**
     * The name under which a page listens to the group in the chat.
     *
     * @param  class-string<StartedAgentWorkEvent>  $group
     * @param  string  $chatId
     * @return string
     */
    private function nameAt(string $group, string $chatId): string
    {
        return LiveGroup::listenedNameAt($group, RecordReference::to(Inbox::class, $chatId));
    }

    /**
     * Gives the agent another name.
     */
    private function rename(AgentResource $agent, string $name = 'Grace'): void
    {
        $this->dispatch(new UpdateAgentCommand($agent->id, UpdateAgentData::new(name: $name)));
    }

    /**
     * The chats whose child agents are read again for what the work changes.
     *
     * @param  callable(): mixed  $work
     * @return list<string>
     */
    private function chatsReadAgainFor(callable $work): array
    {
        Event::fake([StartedAgentWorkChanged::class, StartedAgentGone::class]);

        $work();

        return Event::dispatched(StartedAgentWorkChanged::class)
            ->merge(Event::dispatched(StartedAgentGone::class))
            ->map(static fn (array $sent): string => $sent[0]->inboxId)
            ->unique()
            ->values()
            ->all();
    }
}
