<?php

declare(strict_types=1);

namespace App\Connections\Integrations;

use App\Connections\Integrations\Values\InstanceBase;
use App\Models\Connections\ConnectAttempt;
use App\Models\Connections\IntegrationApplication;
use App\Support\ActorReference;
use Carbon\CarbonImmutable;
use Illuminate\Container\Attributes\Config;

/**
 * Begins a Connect: freezes the instance and its recipients, approves them for the owner, claims the owner's
 * application there, reserves the attempt and its consent at the client, and holds the callback gateway for it.
 */
final readonly class ConnectStarts
{
    public function __construct(
        private ConnectPolicies $policies,
        private IntegrationApprovals $approvals,
        private CallbackIngress $ingress,
        private ClientConsentGate $gate,
        #[Config('journal.integrations.callback_origin')]
        private string $callbackOrigin,
    ) {}

    public function start(
        ActorReference $owner,
        string $provider,
        InstanceBase $base,
        string $requestId,
        CarbonImmutable $now,
    ): ConnectAttempt {
        $redirect = CallbackAddress::at($this->callbackOrigin)->returnFor($provider, 'authorization');
        $unregistered = $this->policies->policyFor($provider, $base, '', $redirect);
        $approved = $this->approvals->approve($unregistered);
        $application = IntegrationApplication::forInstance($owner, $unregistered, $this->callbackOrigin, $approved);
        $policy = $this->policies->policyOf($application, $redirect);
        $fingerprint = hash('sha256', implode("\n", [$provider, $base->root, $policy->digest()]));
        $attempt = ConnectAttempt::reserve($owner, $requestId, $fingerprint, $application, $redirect, $now);
        $this->gate->reserve($owner, $attempt);
        $this->ingress->acquire($attempt->id, $now);

        return $attempt;
    }
}
