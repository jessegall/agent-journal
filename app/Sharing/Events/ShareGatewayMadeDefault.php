<?php

declare(strict_types=1);

namespace App\Sharing\Events;

use App\Bus\Results\DefersUntilCommit;
use App\Sharing\Contracts\ShareGatewayEvent;

/**
 * A gateway configuration became the one new shares open through.
 */
final readonly class ShareGatewayMadeDefault implements ShareEvent, ShareGatewayEvent
{
    use DefersUntilCommit;

    public function __construct(public string $configurationId) {}
}
