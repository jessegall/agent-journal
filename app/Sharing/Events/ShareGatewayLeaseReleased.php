<?php

declare(strict_types=1);

namespace App\Sharing\Events;

use App\Sharing\Contracts\ShareGatewayEvent;

/**
 * The run that held a share gateway operation let it go, so another run may claim it now.
 *
 * @deprecated
 */
final readonly class ShareGatewayLeaseReleased implements ShareEvent, ShareGatewayEvent
{
    public function __construct(public string $operationId) {}
}
