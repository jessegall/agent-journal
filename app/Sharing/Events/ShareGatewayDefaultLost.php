<?php

declare(strict_types=1);

namespace App\Sharing\Events;

use App\Sharing\Contracts\ShareGatewayEvent;

/**
 * A gateway configuration stopped being the one new shares open through, as another became it.
 *
 * @deprecated
 */
final readonly class ShareGatewayDefaultLost implements ShareEvent, ShareGatewayEvent
{
    public function __construct(public string $configurationId) {}
}
