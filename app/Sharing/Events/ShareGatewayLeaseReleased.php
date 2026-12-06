<?php

declare(strict_types=1);

namespace App\Sharing\Events;

use App\Bus\Results\DefersUntilCommit;
use App\Sharing\Contracts\ShareGatewayEvent;

/**
 * The run that held a share gateway operation let it go, so another run may claim it now.
 */
final readonly class ShareGatewayLeaseReleased implements ShareEvent, ShareGatewayEvent
{
    use DefersUntilCommit;

    public function __construct(public string $operationId) {}
}
