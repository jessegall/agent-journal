<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Access\Contracts\CurrentAuthorizer;
use App\Access\Exceptions\ActorNotAllowed;
use App\Agents\Enums\AccessType;

/**
 * An authorizer that lets the actor inspect anything and control nothing, as an inspect-only grant does.
 */
final class InspectOnlyAuthorizer implements CurrentAuthorizer
{
    public function authorize(string $policy, object|string $subject, AccessType $access): void
    {
        if ($access === AccessType::ControlAgentTerminal) {
            throw ActorNotAllowed::to($access, 'agent');
        }
    }

    public function isAuthorized(object $subject, AccessType $access): bool
    {
        return $access !== AccessType::ControlAgentTerminal;
    }

    public function isAuthorizedForModel(string $model, AccessType $access): bool
    {
        return $access !== AccessType::ControlAgentTerminal;
    }

    /**
     * @param  list<AccessType>  $accesses
     * @return list<AccessType>
     */
    public function filterActions(string $policy, object|string $subject, array $accesses): array
    {
        $allowed = array_filter($accesses, fn (AccessType $access) => $access !== AccessType::ControlAgentTerminal);

        return array_values($allowed);
    }
}
