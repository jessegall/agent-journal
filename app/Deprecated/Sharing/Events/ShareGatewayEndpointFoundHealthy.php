<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Events;

use App\Deprecated\Sharing\Contracts\ShareGatewayEvent;
use App\Deprecated\Sharing\Events\ShareEvent;

/**
 * A share gateway endpoint was found healthy.
 *
 * @deprecated
 */
final readonly class ShareGatewayEndpointFoundHealthy implements ShareEvent, ShareGatewayEvent
{
    public function __construct(
        public string $endpointId,
    ) {}
}
