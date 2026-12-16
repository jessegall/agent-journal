<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Contracts\DisplayOnly;
use App\Engine\Sessions\DriverRunStore;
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
final readonly class MarkTurnDone implements DisplayOnly
{
    public function __construct(
        private AgentsApi $agents,
        private CommandBus $commands,
        private DriverRunStore $runs,
    ) {}

    /**
     * Creates the done mark after an agent's message, unless its turn was stopped; a message of anyone else gets none.
     */
    public function handle(MessageCreated $created): void
    {
        $isAgentReply = $this->agents->isAgent($created->writerId);
        $isStopped = $this->isStoppedTurn($created);

        $endsTurn = $isAgentReply && ! $isStopped;

        if ($endsTurn) {
            $data = CreateChatMarkData::from(['type' => ChatMarkType::Done]);

            $this->commands->dispatch(
                new CreateChatMarkCommand($created->inboxId, $data, None::create()),
            );
        }
    }

    /**
     * Whether the message ends a turn that was stopped: its writer's open run was stopped, or it has none left as the
     * stopped run ended.
     */
    private function isStoppedTurn(MessageCreated $created): bool
    {
        foreach (ChatMark::query()->turnStoppedIn($created->inboxId)->option() as $stop) {
            $run = $this->runs->openRunOfActor($created->writerId);

            return $run->isEmpty() || $stop->stopsRunStartedAt($run->get()->created_at);
        }

        return false;
    }
}
