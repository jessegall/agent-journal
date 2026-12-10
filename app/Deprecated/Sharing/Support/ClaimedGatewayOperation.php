<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Support;

use App\Deprecated\Sharing\Enums\GatewayOperationType;
use App\Deprecated\Sharing\Support\Gateways\GatewayOperation;

/**
 * An operation a supervisor run claimed: whether to open or close, and the run, endpoint version, lease and
 * configuration it carries it out under.
 *
 * @deprecated
 */
final readonly class ClaimedGatewayOperation
{
    public function __construct(
        public GatewayOperationType $type,
        public GatewayOperation $operation,
    ) {}
}
