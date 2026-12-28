<?php

declare(strict_types=1);

namespace Domain\Profiles\Shipping;

use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use Domain\Profiles\Data\CreateProfileData;
use Domain\Profiles\Data\ProfileAccessData;
use Domain\Profiles\Models\Profile;

/**
 * The profiles this version of the journal ships, by the key each is shipped under, on the first driver it has.
 */
final readonly class ShippedProfiles
{
    public function __construct(private AccountProviderRegistry $providers) {}

    /**
     * Each shipped profile by its key.
     *
     * @return array<string, CreateProfileData>
     */
    public function all(): array
    {
        $provider = $this->providers->all()[0];

        return [
            Profile::DEFAULT_KEY => CreateProfileData::new(
                Profile::DEFAULT_NAME,
                $provider,
                $provider->models()->strong()->key(),
                __('profiles.listeners.shipped_creator.main_agent_brief'),
                isMainAgent: true,
                access: ProfileAccessData::from([
                    'canStartAgents' => true,
                    'canStartNativeAgents' => true,
                ]),
            ),
            'reviewer' => CreateProfileData::new(
                'Reviewer',
                $provider,
                $provider->models()->strong()->key(),
                __('profiles.listeners.shipped_creator.shipped.brief.review_the_change'),
                access: self::readingAccess(),
            ),
            'researcher' => CreateProfileData::new(
                'Researcher',
                $provider,
                $provider->models()->everyday()->key(),
                __('profiles.listeners.shipped_creator.shipped.brief.find_out_what'),
                access: self::readingAccess(),
            ),
        ];
    }

    /**
     * What an agent may use that changes no file.
     */
    private static function readingAccess(): ProfileAccessData
    {
        return ProfileAccessData::from(['onlyReads' => true]);
    }
}
