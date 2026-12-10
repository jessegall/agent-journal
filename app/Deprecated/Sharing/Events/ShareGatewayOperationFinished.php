<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Events;

use App\Deprecated\Sharing\Contracts\ShareGatewayEvent;
use App\Deprecated\Sharing\Enums\GatewayOutcome;
use App\Deprecated\Sharing\Events\ShareEvent;

/**
 * A share gateway operation finished with the outcome given.
 *
 * @deprecated
 */
final readonly class ShareGatewayOperationFinished implements ShareEvent, ShareGatewayEvent
{
    public function __construct(
        public string $operationId,
        public GatewayOutcome $outcome,
    ) {}
}
