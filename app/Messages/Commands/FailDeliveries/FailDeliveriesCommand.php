<?php

declare(strict_types=1);

namespace App\Messages\Commands\FailDeliveries;

use App\Bus\Attributes\CommandEntryAttribute;
use App\Bus\Attributes\HandledBy;
use App\Bus\Enums\CommandEntry;
use App\Messages\MessageCommand;

/**
 * The queue worker gives up on the messages an agent's failed run was to deliver: each still waiting shows the failure
 * and its reason, so its sender can queue it again.
 *
 * @extends MessageCommand<null>
 */
#[HandledBy(FailDeliveriesHandler::class)]
#[CommandEntryAttribute(CommandEntry::DriverWorker)]
final readonly class FailDeliveriesCommand extends MessageCommand
{
    public function __construct(public string $sessionId, public string $turnId) {}
}
