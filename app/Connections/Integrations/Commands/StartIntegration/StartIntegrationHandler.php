<?php

declare(strict_types=1);

namespace App\Connections\Integrations\Commands\StartIntegration;

use App\Bus\Contracts\CommandHandler;
use App\Connections\Integrations\BrowserHandoff;
use App\Connections\Integrations\CallbackAddress;
use App\Connections\Integrations\CallbackIngress;
use App\Connections\Integrations\ConnectPolicies;
use App\Connections\Integrations\IntegrationApprovals;
use App\Connections\Integrations\Values\InstanceBase;
use App\Models\Connections\ConnectAttempt;
use App\Models\Connections\IntegrationApplication;
use Carbon\CarbonImmutable;
use Illuminate\Container\Attributes\Config;

/**
 * Freezes the instance and its recipients, approves them for the owner, claims the owner's application there, reserves
 * the attempt, holds the callback gateway for it and mints its first browser step.
 */
final readonly class StartIntegrationHandler implements CommandHandler
{
    public function __construct(
        private ConnectPolicies $policies,
        private IntegrationApprovals $approvals,
        private CallbackIngress $ingress,
        private BrowserHandoff $handoff,
        #[Config('journal.integrations.callback_origin')]
        private string $callbackOrigin,
    ) {}

    public function handle(StartIntegrationCommand $command): string
    {
        $owner = $command->dispatchedBy();
        $now = CarbonImmutable::now();
        $base = InstanceBase::fromHttps($command->baseAddress);
        $redirect = CallbackAddress::at($this->callbackOrigin)->returnFor($command->provider, 'authorization');
        $unregistered = $this->policies->policyFor($command->provider, $base, '', $redirect);
        $application = IntegrationApplication::forInstance($owner, $unregistered, $this->callbackOrigin, $this->approvals->approve($unregistered));
        $policy = $this->policies->policyFor($command->provider, $base, (string) $application->oauth_client_id, $redirect);
        $fingerprint = hash('sha256', implode("\n", [$command->provider, $base->root, $policy->digest()]));
        $attempt = ConnectAttempt::reserve($owner, $command->requestId, $fingerprint, $application, $redirect, $now);
        $this->ingress->acquire($attempt->id, $now);

        return $this->handoff->start($attempt, $now);
    }
}
