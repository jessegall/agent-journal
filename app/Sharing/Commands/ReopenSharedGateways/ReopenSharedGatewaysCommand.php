<?php

declare(strict_types=1);

namespace App\Sharing\Commands\ReopenSharedGateways;

use App\Bus\Attributes\CommandEntryAttribute;
use App\Bus\Attributes\HandledBy;
use App\Bus\Enums\CommandEntry;
use App\Sharing\SharingCommand;

/**
 * A sharing supervisor run that just started takes the gateways over and asks to open again the endpoint of every
 * configuration that still serves a live, unexpired share; it answers how many opens it requested.
 *
 * @extends SharingCommand<int>
 */
#[HandledBy(ReopenSharedGatewaysHandler::class)]
#[CommandEntryAttribute(CommandEntry::ShareGateway, 'sharing supervisor')]
final readonly class ReopenSharedGatewaysCommand extends SharingCommand
{
    public function __construct(public string $runId) {}
}
