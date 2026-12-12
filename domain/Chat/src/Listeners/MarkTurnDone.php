<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use Domain\Chat\Commands\CreateChatMark\CreateChatMarkCommand;
use Domain\Chat\Data\CreateChatMarkData;
use Domain\Chat\Enums\ChatMarkType;
use Domain\Chat\Models\ChatMark;
use Domain\Core\Agents\AgentsApi;
use Domain\Core\Inboxes\Events\MessageCreated;
use PhpOption\None;

/**
 * Marks an agent's turn done once it writes its reply in a chat, so the mark follows the reply.
 */
final readonly class MarkTurnDone
{
    public function __construct(private AgentsApi $agents, private CommandBus $commands) {}

    /**
     * Creates the done mark after an agent's message, unless its turn was stopped; a message of anyone else gets none.
     */
    public function handle(MessageCreated $created): void
    {
        $isAgentReply = $this->agents->isAgent($created->writerId);
        $isStopped = ChatMark::query()->turnStoppedIn($created->inboxId)->exists();

        $endsTurn = $isAgentReply && ! $isStopped;

        if ($endsTurn) {
            $data = CreateChatMarkData::from(['type' => ChatMarkType::Done]);

            $this->commands->dispatch(
                new CreateChatMarkCommand($created->inboxId, $data, None::create()),
            );
        }
    }
}
