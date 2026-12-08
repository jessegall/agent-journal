<?php

declare(strict_types=1);

namespace App\Sessions\Commands\EndAgentSession;

use App\Bus\Attributes\CommandEntryAttribute;
use App\Bus\Attributes\HandledBy;
use App\Bus\Enums\CommandEntry;
use App\Sessions\SessionCommand;

/**
 * Ends a session that was asked to leave, once its driver has stopped.
 *
 * @extends SessionCommand<null>
 */
#[HandledBy(EndAgentSessionHandler::class)]
#[CommandEntryAttribute(CommandEntry::DriverWorker, 'end agent session')]
final readonly class EndAgentSessionCommand extends SessionCommand
{
    public function __construct(public string $sessionId) {}
}
