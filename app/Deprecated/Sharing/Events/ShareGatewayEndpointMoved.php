<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Events;

use App\Deprecated\Sharing\Contracts\ShareGatewayEvent;
use App\Deprecated\Sharing\Enums\GatewayEndpointStatus;
use App\Deprecated\Sharing\Events\ShareEvent;

/**
 * A share gateway endpoint moved to the state given.
 *
 * @deprecated
 */
final readonly class ShareGatewayEndpointMoved implements ShareEvent, ShareGatewayEvent
{
    public function __construct(
        public string $endpointId,
        public GatewayEndpointStatus $status,
    ) {}
}
