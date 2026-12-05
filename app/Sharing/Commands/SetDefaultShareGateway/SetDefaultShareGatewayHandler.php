<?php

declare(strict_types=1);

namespace App\Sharing\Commands\SetDefaultShareGateway;

use App\Access\Contracts\SharePolicy;
use App\Sharing\Commands\Support\SharingCommandHandler;
use App\Sharing\Exceptions\GatewayNotSetUp;
use App\Sharing\Models\ShareGatewayConfiguration;
use App\Sharing\Models\ShareInstallation;
use App\Sharing\Support\ShareGatewayRegistry;

/**
 * Under the installation lock, asks the gateway whether it is ready, a read only, then moves the default to the
 * revision; a revision that is the default already changes nothing.
 */
final readonly class SetDefaultShareGatewayHandler extends SharingCommandHandler
{
    public function __construct(private SharePolicy $policy, private ShareGatewayRegistry $gateways) {}

    public function handle(SetDefaultShareGatewayCommand $command): void
    {
        $this->policy->assertEditor($command->dispatchedBy());
        ShareInstallation::create();
        $configuration = ShareGatewayConfiguration::findLockedUsable($command->configurationId);
        $setupCheck = $this->gateways->setupCheckOf($configuration);

        if (! $setupCheck->isComplete()) {
            throw GatewayNotSetUp::forDefault($configuration->gateway_key, $setupCheck->problems);
        }

        if ($configuration->is_default) {
            return;
        }

        foreach (ShareGatewayConfiguration::findLockedDefaultsOtherThan($configuration->id) as $previousDefault) {
            $previousDefault->loseDefault();
        }

        $configuration->makeDefault();
    }
}
