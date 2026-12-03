<?php

declare(strict_types=1);

namespace App\Sharing\Events;

use App\Bus\Results\DefersUntilCommit;
use App\Sharing\Contracts\ShareGatewayEvent;

/**
 * A share gateway operation was claimed by a run on an endpoint.
 */
final readonly class ShareGatewayOperationClaimed implements ShareEvent, ShareGatewayEvent
{
    use DefersUntilCommit;

    public function __construct(
        public string $operationId,
        public string $runId,
    ) {}
}
