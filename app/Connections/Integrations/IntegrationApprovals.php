<?php

declare(strict_types=1);

namespace App\Connections\Integrations;

use App\Connections\Exceptions\IntegrationPolicyChanged;
use App\Models\Connections\ApprovedIntegrationPolicy;
use Closure;

/**
 * Keeps approved integration policies and holds every use of a credential to the one it was approved under: a use
 * whose current policy differs in any recipient, permission or digest is refused before its credentials are read, and
 * a cleanup always reads the recipients that were approved, whatever the module says now.
 */
final readonly class IntegrationApprovals
{
    /**
     * Records the policy as approved and answers its digest, which the connection keeps.
     */
    public function approve(IntegrationPolicy $policy): string
    {
        return ApprovedIntegrationPolicy::approve($policy)->policy_digest;
    }

    /**
     * Runs the use, which reads the credentials, only when the current policy is still the approved one.
     *
     * @template T
     *
     * @param  Closure(IntegrationPolicy): T  $use
     * @return T
     */
    public function borrow(string $approvedDigest, IntegrationPolicy $current, Closure $use): mixed
    {
        if (! ApprovedIntegrationPolicy::isApproved($approvedDigest)) {
            throw IntegrationPolicyChanged::neverApproved($current->module);
        }

        if ($current->digest() !== $approvedDigest) {
            throw IntegrationPolicyChanged::since($current->module);
        }

        return $use($current);
    }

    /**
     * The policy as it was approved, for a cleanup that must reach the recipients its credentials were issued for.
     */
    public function original(string $approvedDigest): IntegrationPolicy
    {
        return ApprovedIntegrationPolicy::findOfDigest($approvedDigest)->policy();
    }
}
