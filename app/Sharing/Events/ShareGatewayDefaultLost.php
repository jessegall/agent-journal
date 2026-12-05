<?php

declare(strict_types=1);

namespace App\Sharing\Events;

use App\Bus\Results\DefersUntilCommit;
use App\Sharing\Contracts\ShareGatewayEvent;

/**
 * A gateway configuration stopped being the one new shares open through, as another became it.
 */
final readonly class ShareGatewayDefaultLost implements ShareEvent, ShareGatewayEvent
{
    use DefersUntilCommit;

    public function __construct(public string $configurationId) {}
}
