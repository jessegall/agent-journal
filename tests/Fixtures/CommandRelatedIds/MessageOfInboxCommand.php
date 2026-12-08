<?php

declare(strict_types=1);

namespace Tests\Fixtures\CommandRelatedIds;

use App\Bus\Command;

/**
 * A command that carries a message's id beside the id of its inbox, the form a child's id travels in.
 *
 * @extends Command<null>
 */
final readonly class MessageOfInboxCommand extends Command
{
    public function __construct(public string $inboxId, public string $messageId) {}
}
