<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\WriteShownText;

use App\Engine\Bus\Attributes\Atomic;
use Domain\Core\Agents\Commands\AgentCommand;
use Domain\Core\Inboxes\Contracts\MessageHeader;

/**
 * Writes what an agent showed while it works as its message in the inbox.
 *
 * @extends AgentCommand<MessageHeader>
 */
#[Atomic]
final readonly class WriteShownTextCommand extends AgentCommand
{
    public function __construct(public string $actorId, public string $inboxId, public string $text) {}
}
