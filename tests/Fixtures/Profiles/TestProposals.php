<?php

declare(strict_types=1);

namespace Tests\Fixtures\Profiles;

use App\Profiles\Data\DelegationPolicy;
use App\Profiles\Enums\InstancePolicy;
use App\Profiles\Enums\ModelTier;
use App\Profiles\PolicyOverride;
use App\Profiles\ProfileProposal;
use App\Profiles\ProposedProfile;
use App\Profiles\Dtos\RefusedGrant;
use App\Profiles\Data\ProfileBase;
use App\Profiles\Data\ProfileKey;

/**
 * Proposals of profiles that take every policy field from their type's defaults, as tests that only need some
 * activated profile use.
 */
final class TestProposals
{
    /**
     * @param  list<RefusedGrant>  $refusedGrants
     */
    public static function profile(
        string $key,
        ProfileBase $type,
        string $instructions = 'Work.',
        ModelTier $tier = ModelTier::Inventive,
        array $refusedGrants = [],
        InstancePolicy $instances = InstancePolicy::Reusable,
        string $preferredDriver = 'claude',
        DelegationPolicy $delegation = new DelegationPolicy(),
    ): ProposedProfile {
        return new ProposedProfile(
            ProfileKey::fromString($key),
            $key,
            $type,
            $instructions,
            $tier,
            $preferredDriver,
            null,
            PolicyOverride::none(),
            [],
            $refusedGrants,
            instances: $instances,
            delegation: $delegation,
        );
    }

    public static function of(ProposedProfile ...$profiles): ProfileProposal
    {
        return new ProfileProposal(1, [], array_values($profiles));
    }
}
