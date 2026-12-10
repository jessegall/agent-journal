<?php

declare(strict_types=1);

namespace App\Sharing\Events;

use App\Sharing\Contracts\ShareGatewayEvent;

/**
 * A gateway configuration became the one new shares open through.
 *
 * @deprecated
 */
final readonly class ShareGatewayMadeDefault implements ShareEvent, ShareGatewayEvent
{
    public function __construct(public string $configurationId) {}
}
