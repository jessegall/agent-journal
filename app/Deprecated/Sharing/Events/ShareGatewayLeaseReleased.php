<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Events;

use App\Deprecated\Sharing\Contracts\ShareGatewayEvent;
use App\Deprecated\Sharing\Events\ShareEvent;

/**
 * The run that held a share gateway operation let it go, so another run may claim it now.
 *
 * @deprecated
 */
final readonly class ShareGatewayLeaseReleased implements ShareEvent, ShareGatewayEvent
{
    public function __construct(public string $operationId) {}
}
