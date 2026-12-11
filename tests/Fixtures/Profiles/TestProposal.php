<?php

declare(strict_types=1);

namespace Tests\Fixtures\Profiles;

use App\Agents\Enums\ModelTier;
use App\Deprecated\Drivers\DriverKey;
use App\Deprecated\Sessions\Support\StartProfileKey;
use Domain\Profiles\Support\PolicyOverride;
use Domain\Profiles\Support\ProfileProposal;
use Domain\Profiles\Support\ProposedProfile;

/**
 * Proposals of profiles that take every policy field from the journal's defaults, as tests that only need some
 * activated profile use.
 */
final class TestProposal
{
    public static function profile(
        string $key,
        string $instructions = 'Work.',
        ModelTier $tier = ModelTier::Inventive,
        string $preferredDriver = 'claude',
    ): ProposedProfile {
        $startProfileKey = StartProfileKey::fromString($key);
        $driverKey = DriverKey::fromString($preferredDriver);

        return new ProposedProfile(
            $startProfileKey,
            $key,
            $instructions,
            $tier,
            $driverKey,
            null,
            PolicyOverride::none(),
            [],
        );
    }

    public static function of(ProposedProfile ...$profiles): ProfileProposal
    {
        return new ProfileProposal(1, PolicyOverride::none(), array_values($profiles));
    }
}
