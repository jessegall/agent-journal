<?php

declare(strict_types=1);

namespace App\Sharing\Events;

use App\Bus\Results\DefersUntilCommit;
use App\Sharing\Contracts\ShareGatewayEvent;
use App\Sharing\Enums\GatewayEndpointStatus;

/**
 * A share gateway endpoint moved to the state given.
 */
final readonly class ShareGatewayEndpointMoved implements ShareEvent, ShareGatewayEvent
{
    use DefersUntilCommit;

    public function __construct(
        public string $endpointId,
        public GatewayEndpointStatus $status,
    ) {}
}
