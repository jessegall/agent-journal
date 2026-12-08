<?php

declare(strict_types=1);

namespace Tests\Fixtures\CommandRelatedIds;

use App\Bus\Command;

/**
 * A command that carries a message's id without the id of the inbox it belongs to.
 *
 * @extends Command<null>
 */
final readonly class MessageAloneCommand extends Command
{
    public function __construct(public string $messageId) {}
}
