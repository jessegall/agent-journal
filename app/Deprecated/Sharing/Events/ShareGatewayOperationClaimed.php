<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Events;

use App\Deprecated\Sharing\Contracts\ShareGatewayEvent;
use App\Deprecated\Sharing\Events\ShareEvent;

/**
 * A share gateway operation was claimed by a run on an endpoint.
 *
 * @deprecated
 */
final readonly class ShareGatewayOperationClaimed implements ShareEvent, ShareGatewayEvent
{
    public function __construct(
        public string $operationId,
        public string $runId,
    ) {}
}
