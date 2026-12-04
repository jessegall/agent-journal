<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\RemoveChat;

use App\Bus\Command;

/**
 * @extends Command<null>
 */
final readonly class RemoveChatCommand extends Command
{
    public function __construct(public string $inboxId) {}
}
