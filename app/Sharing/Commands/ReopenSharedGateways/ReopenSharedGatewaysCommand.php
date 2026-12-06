<?php

declare(strict_types=1);

namespace App\Sharing\Commands\ReopenSharedGateways;

use App\Bus\Attributes\CommandEntryAttribute;
use App\Bus\Command;
use App\Bus\Enums\CommandEntry;

/**
 * A sharing supervisor run that just started takes the gateways over and asks to open again the endpoint of every
 * configuration that still serves a live, unexpired share; it answers how many opens it requested.
 *
 * @extends Command<int>
 */
#[CommandEntryAttribute(CommandEntry::ShareGateway)]
final readonly class ReopenSharedGatewaysCommand extends Command
{
    public function __construct(public string $runId) {}
}
