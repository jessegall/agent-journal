<?php

declare(strict_types=1);

namespace Tests\Fixtures\Profiles;

use App\Drivers\DriverKey;
use App\Profiles\Enums\ModelTier;
use App\Profiles\PolicyOverride;
use Domain\Profiles\Support\ProfileProposal;
use App\Profiles\ProposedProfile;
use App\Profiles\Dtos\RefusedGrant;
use App\Profiles\Data\ProfileBase;
use App\Profiles\ProfileKey;

/**
 * Proposals of profiles that take every policy field from their type's defaults, as tests that only need some
 * activated profile use.
 */
final class TestProposal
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
        string $preferredDriver = 'claude',
    ): ProposedProfile {
        return new ProposedProfile(
            ProfileKey::fromString($key),
            $key,
            $type,
            $instructions,
            $tier,
            DriverKey::fromString($preferredDriver),
            null,
            PolicyOverride::none(),
            [],
            $refusedGrants,
        );
    }

    public static function of(ProposedProfile ...$profiles): ProfileProposal
    {
        return new ProfileProposal(1, [], array_values($profiles));
    }
}
