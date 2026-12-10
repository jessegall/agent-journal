<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Commands\MakeShareGatewayDefault;

use App\Deprecated\Bus\Attributes\Commands\RequiresRequestKey;
use App\Deprecated\Sharing\SharingCommand;

/**
 * The owner makes a saved gateway revision the default, once the gateway is ready; its settings stay as they were.
 *
 * @extends SharingCommand<null>
 *
 * @deprecated
 */
#[RequiresRequestKey(retentionDays: 31, refusalDays: 365)]
final readonly class MakeShareGatewayDefaultCommand extends SharingCommand
{
    public function __construct(
        public string $configurationId,
        public string $requestKey,
    ) {}
}
