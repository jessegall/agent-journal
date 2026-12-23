<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Listeners;

use Domain\Chat\Events\SubagentWorkChanged;
use Domain\Chat\Listeners\ShowSubagentWork;
use Domain\Core\Agents\Commands\DeleteAgent\DeleteAgentCommand;
use Domain\Core\Agents\Commands\UpdateAgent\UpdateAgentCommand;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Data\DeleteAgentData;
use Domain\Core\Agents\Data\UpdateAgentData;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Illuminate\Support\Facades\Event;
use Tests\Support\Attributes\ListenerTest;
use Tests\Support\EngineTestCase;

#[ListenerTest(ShowSubagentWork::class)]
final class ShowSubagentWorkTest extends EngineTestCase
{
    use SeedsAssignments;

    public function test_the_chat_of_a_subagent_hears_that_it_changed_and_that_it_is_gone(): void
    {
        [, $child] = $this->assignedFamily();
        $given = $this->domain(AgentsApi::class)->findOrFailById($child->id);
        $origin = InboxSubject::inboxIdOf($given->originSubject->get())->get();

        $this->assertSame([$origin], $this->chatsToldOf(fn () => $this->rename($child)));
        $delete = new DeleteAgentCommand($child->id, DeleteAgentData::new());

        $this->assertSame([$origin], $this->chatsToldOf(fn () => $this->dispatch($delete)));
    }

    public function test_no_chat_hears_of_an_agent_nobody_started(): void
    {
        [$parent] = $this->assignedFamily();

        $this->assertSame([], $this->chatsToldOf(fn () => $this->rename($parent)));
    }

    /**
     * Gives the agent another name.
     */
    private function rename(AgentResource $agent): void
    {
        $this->dispatch(new UpdateAgentCommand($agent->id, UpdateAgentData::new(name: 'Grace')));
    }

    /**
     * The chats that hear that the work of a subagent changed by what is done.
     *
     * @param  callable(): mixed  $work
     * @return list<string>
     */
    private function chatsToldOf(callable $work): array
    {
        Event::fake([SubagentWorkChanged::class]);

        $work();

        return Event::dispatched(SubagentWorkChanged::class)
            ->map(static fn (array $sent): string => $sent[0]->inboxId)
            ->unique()
            ->values()
            ->all();
    }
}
