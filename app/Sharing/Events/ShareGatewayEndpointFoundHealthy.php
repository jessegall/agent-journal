<?php

declare(strict_types=1);

namespace App\Sharing\Events;

use App\Sharing\Contracts\ShareGatewayEvent;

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
