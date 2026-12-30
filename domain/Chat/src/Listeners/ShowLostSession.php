<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Actors\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Sessions\Events\AgentSessionLost;
use Domain\Chat\Commands\MarkAgentChange\MarkAgentChangeCommand;
use Domain\Chat\Data\AgentChangeData;
use Domain\Chat\Enums\AgentChangeState;
use Domain\Core\Agents\Contracts\AgentUserChat;

/**
 * Says in the chat of an agent that it begins a new session, as its earlier conversation is gone.
 */
final readonly class ShowLostSession
{
    public function __construct(
        private ActorResolver $actors,
        private AgentUserChat $userChat,
        private CurrentActor $current,
        private CommandBus $commands,
    ) {}

    /**
     * Puts the line at the end of the chat; nothing for an agent that has no chat with a user.
     */
    public function handle(AgentSessionLost $lost): void
    {
        $change = AgentChangeData::from([
            'text' => __('chat.agent_change.new_session'),
            'state' => AgentChangeState::Ready,
        ]);

        foreach ($this->userChat->of($this->actors->actorOf($lost->actorId)) as $chatId) {
            $command = new MarkAgentChangeCommand($chatId, $change);

            $this->current->actingAs($lost->actorId, fn (): mixed => $this->commands->dispatch($command));
        }
    }
}
