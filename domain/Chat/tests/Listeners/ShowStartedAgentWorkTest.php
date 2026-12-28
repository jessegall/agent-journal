<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Listeners;

use Domain\Chat\Broadcasts\ChildStateShown;
use Domain\Chat\Events\StartedAgentWorkChanged;
use Domain\Chat\Listeners\ShowStartedAgentWork;
use Domain\Core\Agents\Commands\DeleteAgent\DeleteAgentCommand;
use Domain\Core\Agents\Commands\UpdateAgent\UpdateAgentCommand;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Data\DeleteAgentData;
use Domain\Core\Agents\Data\UpdateAgentData;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ShowStartedAgentWork::class)]
final class ShowStartedAgentWorkTest extends EngineTestCase
{
    use SeedsAssignments;

    public function test_the_chat_of_a_child_is_read_again_when_it_changes_and_when_it_is_deleted(): void
    {
        [, $child] = $this->assignedFamily();
        $given = $this->domain(AgentsApi::class)->findOrFailById($child->id);
        $origin = InboxSubject::inboxIdOf($given->originSubject->get())->get();

        $this->assertSame([$origin], $this->chatsReadAgainFor(fn () => $this->rename($child)));

        $delete = new DeleteAgentCommand($child->id, DeleteAgentData::new());

        $this->assertSame([$origin], $this->chatsReadAgainFor(fn () => $this->dispatch($delete)));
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

        $this->assertSame([$child->id], $states);
        $this->assertLessThanOrEqual(1, count($readsAllMessages));
    }

    /**
     * Gives the agent another name.
     */
    private function rename(AgentResource $agent): void
    {
        $this->dispatch(new UpdateAgentCommand($agent->id, UpdateAgentData::new(name: 'Grace')));
    }

    /**
     * The chats whose child agents are read again for what the work changes.
     *
     * @param  callable(): mixed  $work
     * @return list<string>
     */
    private function chatsReadAgainFor(callable $work): array
    {
        Event::fake([StartedAgentWorkChanged::class]);

        $work();

        return Event::dispatched(StartedAgentWorkChanged::class)
            ->map(static fn (array $sent): string => $sent[0]->inboxId)
            ->unique()
            ->values()
            ->all();
    }
}
