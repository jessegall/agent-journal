<?php

declare(strict_types=1);

namespace App\Connections\Integrations\Commands\SaveIntegrationApplication;

use App\Bus\Contracts\CommandHandler;
use App\Connections\Integrations\ConnectPolicies;
use App\Connections\Integrations\IntegrationApprovals;
use App\Connections\Integrations\IntegrationSecrets;
use App\Connections\Integrations\Values\InstanceBase;
use App\Models\Connections\IntegrationApplication;

/**
 * Registers the owner's own application with the client they set up: the policy is approved again for this client,
 * since a new client is a new recipient, and a client secret that does not open for the application is refused.
 */
final readonly class SaveIntegrationApplicationHandler implements CommandHandler
{
    public function __construct(
        private ConnectPolicies $policies,
        private IntegrationApprovals $approvals,
        private IntegrationSecrets $secrets,
    ) {}

    public function handle(SaveIntegrationApplicationCommand $command): void
    {
        $application = IntegrationApplication::findLockedOfOwner($command->applicationId, $command->dispatchedBy());
        $this->secrets->value($command->secretRef, $application->id);
        $callback = $application->callback_origin.'/integrations/callback/'.$application->provider.'/authorization';

        $policy = $this->policies->policyFor(
            $application->provider,
            InstanceBase::fromHttps($application->canonical_base),
            $command->clientId,
            $callback,
        );

        $approved = $this->approvals->approve($policy);
        $application->recordRegistration($command->clientId, $command->clientId, '', $command->secretRef, $approved);
    }
}
