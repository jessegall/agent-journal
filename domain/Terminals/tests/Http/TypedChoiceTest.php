<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Http;

use App\Engine\Records\RecordReference;
use App\Engine\Sessions\Resources\DriverRunResource;
use App\Http\Attributes\DataResolver;
use Domain\Core\Agents\Commands\RecordUsedChoice\RecordUsedChoiceCommand;
use Domain\Core\Agents\Commands\UpdateAgent\UpdateAgentCommand;
use Domain\Core\Agents\Data\UpdateAgentData;
use Domain\Core\Agents\Data\UsedChoiceData;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Terminals\Events\TerminalSettingsEvent;
use Domain\Terminals\Events\TerminalSettingsTyped;
use Domain\Terminals\Http\Extensions\TypedChoice;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Support\SettingsLineWriter;
use Domain\Terminals\Tests\Concerns\StartsTerminalChats;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * What the chat says of a choice that was typed in a terminal before the driver there reports it.
 */
#[TestSubject(TypedChoice::class)]
final class TypedChoiceTest extends EngineTestCase
{
    use StartsTerminalChats;

    public function test_a_choice_is_ready_in_the_chat_once_all_of_it_was_typed(): void
    {
        $run = $this->startedClaudeChat();
        $chat = TerminalChat::query()->forRun($run->id)->sole();
        $agent = Agent::query()->forActorIds([$run->actorId])->sole();

        $this->startOnChoice($agent, $chat);
        $this->dispatch(new UpdateAgentCommand($agent->id, UpdateAgentData::new(model: 'opus', effort: 'high')));

        $this->assertSame('queued', $this->stateIn($chat));

        $this->typeNextLine($run);

        $this->assertSame('queued', $this->stateIn($chat));

        $this->typeNextLine($run);

        $this->assertSame('ready', $this->stateIn($chat));

        $this->dispatch(new UpdateAgentCommand($agent->id, UpdateAgentData::new(effort: 'low')));

        $this->assertSame('queued', $this->stateIn($chat));
    }

    public function test_the_page_of_the_chat_reads_it_again_when_something_was_typed(): void
    {
        $run = $this->startedClaudeChat();
        $chat = TerminalChat::query()->forRun($run->id)->sole();
        $agent = Agent::query()->forActorIds([$run->actorId])->sole();
        $place = RecordReference::to(Inbox::class, $chat->inbox_id);

        $this->startOnChoice($agent, $chat);
        $this->dispatch(new UpdateAgentCommand($agent->id, UpdateAgentData::new(effort: 'high')));

        $this->recordEvents();
        $this->typeNextLine($run);

        $this->assertRaised(
            TerminalSettingsTyped::class,
            static fn (TerminalSettingsTyped $typed): bool => $typed->inboxId === $chat->inbox_id,
        );

        $this->assertSame(
            [DataResolver::broadcastNameAt(TerminalSettingsEvent::class, $place)],
            $this->app->make(TypedChoice::class)->reloadEventsOf($chat->inbox_id),
        );
    }

    /**
     * Has the driver of the chat start on what is chosen for the agent.
     */
    private function startOnChoice(Agent $agent, TerminalChat $chat): void
    {
        $choice = UsedChoiceData::ofAgent($agent->asResource());

        $this->dispatch(new RecordUsedChoiceCommand($agent->id, $choice, $chat->inbox_id));
    }

    /**
     * Has the terminal of the run type the next line the journal has for its driver.
     */
    private function typeNextLine(DriverRunResource $run): void
    {
        $this->assertTrue($this->app->make(SettingsLineWriter::class)->takeFor($run->id)->isDefined());
    }

    /**
     * How far the change is that the page of the chat shows.
     */
    private function stateIn(TerminalChat $chat): string
    {
        return $this->get("/chats/{$chat->inbox_id}")->inertiaProps('agentBar.change.state');
    }
}
