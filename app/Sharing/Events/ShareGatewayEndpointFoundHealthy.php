<?php

declare(strict_types=1);

namespace App\Sharing\Events;

use App\Bus\Results\DefersUntilCommit;
use App\Sharing\Contracts\ShareGatewayEvent;

/**
 * A share gateway endpoint was found healthy.
 */
final readonly class ShareGatewayEndpointFoundHealthy implements ShareEvent, ShareGatewayEvent
{
    use DefersUntilCommit;

    public function __construct(
        public string $endpointId,
    ) {}
}
