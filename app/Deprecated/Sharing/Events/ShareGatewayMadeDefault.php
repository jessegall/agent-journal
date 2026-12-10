<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Events;

use App\Deprecated\Sharing\Contracts\ShareGatewayEvent;
use App\Deprecated\Sharing\Events\ShareEvent;

/**
 * A gateway configuration became the one new shares open through.
 *
 * @deprecated
 */
final readonly class ShareGatewayMadeDefault implements ShareEvent, ShareGatewayEvent
{
    public function __construct(public string $configurationId) {}
}
