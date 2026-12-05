<?php

declare(strict_types=1);

namespace App\Sharing\Commands\SetDefaultShareGateway;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Command;
use App\Sharing\Policies\SharingPolicy;

/**
 * Makes one usable gateway revision the default once the gateway is ready, ending the default of any other; the
 * actions that choose a default run it.
 *
 * @extends Command<null>
 */
#[Authorize(SharingPolicy::class, AccessType::CreateShares)]
final readonly class SetDefaultShareGatewayCommand extends Command
{
    public function __construct(public string $configurationId) {}
}
