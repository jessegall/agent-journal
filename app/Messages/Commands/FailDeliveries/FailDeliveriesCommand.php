<?php

declare(strict_types=1);

namespace App\Messages\Commands\FailDeliveries;

use App\Bus\Attributes\CommandEntryAttribute;
use App\Bus\Command;
use App\Bus\Enums\CommandEntry;

/**
 * The queue worker gives up on the messages an agent's failed run was to deliver: each still waiting shows the failure
 * and its reason, so its sender can queue it again.
 *
 * @extends Command<null>
 */
#[CommandEntryAttribute(CommandEntry::DriverWorker)]
final readonly class FailDeliveriesCommand extends Command
{
    public function __construct(public string $agentId, public string $turnId) {}
}
