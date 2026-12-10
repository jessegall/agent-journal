<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Commands\ReopenSharedGateways;

use App\Deprecated\Sharing\SharingCommand;

/**
 * A sharing supervisor run that just started takes the gateways over and asks to open again the endpoint of every
 * configuration that still serves a live, unexpired share; it answers how many opens it requested.
 *
 * @extends SharingCommand<int>
 *
 * @deprecated
 */
final readonly class ReopenSharedGatewaysCommand extends SharingCommand
{
    public function __construct(public string $runId) {}
}
