<?php

declare(strict_types=1);

namespace App\Sharing\Commands\DisableShareGateway;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\Commands\RequiresRequestKey;
use App\Bus\Attributes\HandledBy;
use App\Sharing\Policies\SharingPolicy;
use App\Sharing\SharingCommand;
use App\Sharing\Support\Gateways\GatewayConfiguration;

/**
 * The owner takes a gateway configuration out of use: every share it serves is revoked first, then its endpoint is
 * asked to close. The provider's account and domain are never touched.
 *
 * @extends SharingCommand<GatewayConfiguration>
 */
#[HandledBy(DisableShareGatewayHandler::class)]
#[RequiresRequestKey(retentionDays: 31, refusalDays: 365)]
#[Authorize(SharingPolicy::class, AccessType::EditShares)]
final readonly class DisableShareGatewayCommand extends SharingCommand
{
    public function __construct(
        public string $configurationId,
        public string $requestKey,
    ) {}
}
