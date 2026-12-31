<?php

declare(strict_types=1);

namespace Domain\TestExtension\Commands\TryNotesAgentStart;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\TestExtension\Data\TryNotesAgentStartData;

#[Handles(TryNotesAgentStartCommand::class)]
final readonly class TryNotesAgentStartHandler extends CommandHandler
{
    public function __construct(private AgentsApi $agents) {}

    /**
     * Tries the start again, for who may write in the chat.
     */
    public function handle(TryNotesAgentStartData $data): bool
    {
        return $this->agents->tryStartAgain($data->actor, $data->chat);
    }
}
