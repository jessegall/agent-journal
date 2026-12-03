<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\PublishRestartToChat;

use App\Bus\Attributes\RepeatableRead;
use App\Bus\Command;

/**
 * A restart asked of an agent docks in that agent's own chat with a chat mark that reads its card.
 *
 * @extends Command<null>
 */
#[RepeatableRead]
final readonly class PublishRestartToChatCommand extends Command
{
    public function __construct(public string $restartId) {}
}
