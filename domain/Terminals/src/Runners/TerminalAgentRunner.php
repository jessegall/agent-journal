<?php

declare(strict_types=1);

namespace Domain\Terminals\Runners;

use App\Engine\Bus\Contracts\CommandBus;
use Domain\Core\Agents\Contracts\AgentNotice;
use Domain\Core\Agents\Contracts\AgentRunner;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Terminals\Commands\StartLocalSubagentAgain\StartLocalSubagentAgainCommand;
use Domain\Terminals\Models\TerminalChat;
use Override;

/**
 * Runs the agents of chats started in a linked folder in the terminal on the user's machine, never in a container: work
 * for them waits until the driver in the terminal takes it up.
 */
final readonly class TerminalAgentRunner implements AgentRunner
{
    public function __construct(private AgentsApi $agents, private CommandBus $commands) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function claims(string $actorId): bool
    {
        return TerminalChat::query()->forAgent($actorId)->exists();
    }

    /**
     * Holds the work for the agent, whose driver in the terminal is sent at its next hook. A subagent whose program ended
     * is started again while its parent's terminal is open.
     */
    #[Override]
    public function deliver(AgentNotice $notice): void
    {
        $this->agents->holdNotice($notice);

        foreach (TerminalChat::query()->forAgent($notice->actorId())->option()->filter(
            self::canStartAgain(...),
        ) as $chat) {
            $this->commands->dispatch(new StartLocalSubagentAgainCommand($chat->id));
        }
    }

    /**
     * Whether the chat is of a subagent that is offline, with a parent whose terminal can start it; one that is only quiet
     * may still come back, and a second driver beside it would write in the same folder.
     */
    private static function canStartAgain(TerminalChat $chat): bool
    {
        return ! $chat->is_connected && $chat->parent_actor_id
            ->filter(static fn (string $parentActorId): bool => TerminalChat::query()->forAgent(
                $parentActorId,
            )->connected()->exists())
            ->isDefined();
    }
}
