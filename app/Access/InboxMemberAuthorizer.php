<?php

declare(strict_types=1);

namespace App\Access;

use App\Access\Concerns\ChecksRecordPolicies;
use App\Access\Contracts\Authorizer;
use App\Actors\Contracts\Actor;
use App\Agents\Enums\AccessType;
use App\Inboxes\Contracts\InboxMemberPolicyRegistry as InboxMemberPolicyRegistryContract;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Auth\Access\Gate;

/**
 * What an inbox member may do: only what an inbox policy guards, and on a record only what that record's policy
 * permits. Tasks, plans, documents, settings, sharing, connections, agents and approvals all refuse it.
 */
final readonly class InboxMemberAuthorizer implements Authorizer
{
    use ChecksRecordPolicies;

    public function __construct(private InboxMemberPolicyRegistryContract $policies, private Gate $gate) {}

    public function evaluate(string $policy, Actor $actor, object|string $subject, AccessType $access): Response
    {
        if (! $this->policies->allows($policy, $access)) {
            return Response::deny('An inbox member may only use the inboxes it is in.');
        }

        return self::recordResponse($this->gate, $policy, $actor, $subject, $access);
    }
}
