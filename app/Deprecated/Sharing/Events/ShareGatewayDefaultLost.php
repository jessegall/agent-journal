<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Events;

use App\Deprecated\Sharing\Contracts\ShareGatewayEvent;
use App\Deprecated\Sharing\Events\ShareEvent;

/**
 * A gateway configuration stopped being the one new shares open through, as another became it.
 *
 * @deprecated
 */
final readonly class ShareGatewayDefaultLost implements ShareEvent, ShareGatewayEvent
{
    public function __construct(public string $configurationId) {}
}
