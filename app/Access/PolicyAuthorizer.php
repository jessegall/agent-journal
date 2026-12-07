<?php

declare(strict_types=1);

namespace App\Access;

use App\Access\Concerns\ChecksRecordPolicies;
use App\Access\Contracts\Authorizer;
use App\Access\Contracts\PolicyCatalogue;
use App\Actors\Contracts\Actor;
use App\Agents\Enums\AccessType;
use App\Profiles\Data\ProfileAuthorization;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Auth\Access\Gate;

/**
 * The authorizer of a profile that works through policies: the pair must be available and held, and a record policy
 * then decides on the locked record through Laravel's Gate. A grant-only policy is never built.
 */
final readonly class PolicyAuthorizer implements Authorizer
{
    use ChecksRecordPolicies;

    public function __construct(
        private ProfileAuthorization $grants,
        private PolicyCatalogue $catalogue,
        private Gate $gate,
    ) {}

    public function evaluate(string $policy, Actor $actor, object|string $subject, AccessType $access): Response
    {
        $this->catalogue->assertGrantable($policy, $access);

        if (! $this->grants->grants($policy, $access)) {
            return Response::deny("The profile does not grant {$access->value} on {$policy}.");
        }

        return self::recordResponse($this->gate, $policy, $actor, $subject, $access);
    }
}
