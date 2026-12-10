<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Commands\HoldGatewayRun;

use App\Deprecated\Sharing\SharingCommand;

/**
 * Holds the gateways for a supervisor run. Only claiming a gateway operation, reopening the shared gateways and
 * recording a gateway's health run it.
 *
 * @extends SharingCommand<null>
 *
 * @deprecated
 */
final readonly class HoldGatewayRunCommand extends SharingCommand
{
    public function __construct(public string $runId) {}
}
