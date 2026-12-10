<?php

declare(strict_types=1);

namespace Tests\Fixtures\Profiles;

use App\Drivers\DriverKey;
use App\Agents\Enums\ModelTier;
use Domain\Profiles\Support\PolicyOverride;
use Domain\Profiles\Support\ProfileProposal;
use Domain\Profiles\Support\ProposedProfile;
use App\Access\Dtos\RefusedGrant;
use App\Sessions\Data\ProfileBase;
use App\Sessions\Support\StartProfileKey;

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
        $startProfileKey = StartProfileKey::fromString($key);
        $driverKey = DriverKey::fromString($preferredDriver);
        return new ProposedProfile(
            $startProfileKey,
            $key,
            $type,
            $instructions,
            $tier,
            $driverKey,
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
