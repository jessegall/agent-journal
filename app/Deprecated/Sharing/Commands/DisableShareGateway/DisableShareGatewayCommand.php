<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Commands\DisableShareGateway;

use App\Deprecated\Bus\Attributes\Commands\RequiresRequestKey;
use App\Deprecated\Sharing\SharingCommand;
use App\Deprecated\Sharing\Support\Gateways\GatewayConfiguration;

/**
 * The owner takes a gateway configuration out of use: every share it serves is revoked first, then its endpoint is
 * asked to close. The provider's account and domain are never touched.
 *
 * @extends SharingCommand<GatewayConfiguration>
 *
 * @deprecated
 */
#[RequiresRequestKey(retentionDays: 31, refusalDays: 365)]
final readonly class DisableShareGatewayCommand extends SharingCommand
{
    public function __construct(
        public string $configurationId,
        public string $requestKey,
    ) {}
}
