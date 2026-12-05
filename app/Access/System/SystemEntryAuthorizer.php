<?php

declare(strict_types=1);

namespace App\Access\System;

use App\Access\Contracts\Authorizer;
use App\Access\Contracts\Policy;
use App\Actors\Contracts\Actor;
use App\Agents\Enums\AccessType;
use Illuminate\Auth\Access\Response;

/**
 * The authorizer of one trusted entry of the journal itself: it may act only on the subjects of the policies its
 * entry is registered for, so the host's grant never reaches a share and the publisher's never reaches a host.
 */
final readonly class SystemEntryAuthorizer implements Authorizer
{
    /**
     * @param  array<class-string<Policy>, list<AccessType>|null>  $policies
     */
    public function __construct(private array $policies) {}

    public function evaluate(string $policy, Actor $actor, object|string $subject, AccessType $access): Response
    {
        if ($this->allows($policy, $access)) {
            return Response::allow();
        }

        return Response::deny("This trusted entry acts under no {$policy}.");
    }

    /** @param class-string<Policy> $policy */
    private function allows(string $policy, AccessType $access): bool
    {
        if (! array_key_exists($policy, $this->policies)) {
            return false;
        }

        $accesses = $this->policies[$policy];

        return $accesses === null || in_array($access, $accesses, true);
    }
}
