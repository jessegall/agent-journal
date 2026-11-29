<?php

declare(strict_types=1);

namespace Tests\Support\Connections;

use App\Connections\Integrations\IntegrationApprovals;
use App\Connections\Integrations\IntegrationPolicy;
use App\Connections\Integrations\IntegrationRegistry;
use App\Connections\Integrations\Values\InstanceBase;
use App\Connections\Integrations\Values\ModuleDigests;
use App\Models\Connections\ConnectAttempt;
use App\Models\Connections\IntegrationApplication;
use App\Support\ActorReference;
use Carbon\CarbonImmutable;

/**
 * Connect attempts of one owner at hosted GitLab, under an approved policy, for tests of what follows an attempt.
 */
trait ArrangesConnectAttempts
{
    protected const string CALLBACK = 'https://callbacks.example/integrations/callback/gitlab/authorization';

    protected function connectOwner(): ActorReference
    {
        return ActorReference::forUser('01JOWNER000000000000000001');
    }

    protected function connectApplication(): IntegrationApplication
    {
        $gitlab = $this->app->make(IntegrationRegistry::class)->get('gitlab')->definition;
        $policy = IntegrationPolicy::of(
            $gitlab,
            $gitlab->addressesAt(InstanceBase::fromHttps('https://gitlab.com')),
            'client-1',
            self::CALLBACK,
            new ModuleDigests('manifest', 'code'),
        );
        $digest = $this->app->make(IntegrationApprovals::class)->approve($policy);

        return IntegrationApplication::forInstance($this->connectOwner(), $policy, 'https://callbacks.example', $digest);
    }

    protected function connectAttempt(string $requestId, string $fingerprint = 'fingerprint-a'): ConnectAttempt
    {
        return ConnectAttempt::reserve(
            $this->connectOwner(),
            $requestId,
            hash('sha256', $fingerprint),
            $this->connectApplication(),
            self::CALLBACK,
            CarbonImmutable::now(),
        );
    }
}
