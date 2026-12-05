<?php

declare(strict_types=1);

namespace App\Sharing\Commands\MakeShareGatewayDefault;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\Commands\RequiresRequestKey;
use App\Bus\Command;
use App\Sharing\Policies\SharingPolicy;

/**
 * The owner makes a saved gateway revision the default, once the gateway is ready; its settings stay as they were.
 *
 * @extends Command<null>
 */
#[RequiresRequestKey(retentionDays: 31, refusalDays: 365)]
#[Authorize(SharingPolicy::class, AccessType::CreateShares)]
final readonly class MakeShareGatewayDefaultCommand extends Command
{
    public function __construct(
        public string $configurationId,
        public string $requestKey,
    ) {}
}
