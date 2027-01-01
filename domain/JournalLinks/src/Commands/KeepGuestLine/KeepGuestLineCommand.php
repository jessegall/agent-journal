<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Commands\KeepGuestLine;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Command;

/**
 * Brings what the guests of a chat read of one message up to date with the message.
 *
 * @extends Command<bool>
 */
#[InternalCommand]
final readonly class KeepGuestLineCommand extends Command
{
    public function __construct(public string $messageId, public string $inboxId) {}
}
