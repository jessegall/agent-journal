<?php

declare(strict_types=1);

namespace Domain\Profiles\Shipping;

use App\Engine\Domains\Dto\ShippedVersion;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Contracts\DriverModel;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Profiles\Data\CreateProfileData;
use Domain\Profiles\Data\ProfileAccessData;
use Domain\Profiles\Models\Profile;
use Illuminate\Container\Attributes\Scoped;

/**
 * The profiles this version of the journal ships, by the key each is shipped under. Each names its preferred driver and
 * model by strength; the other drivers get the model of the same strength.
 */
#[Scoped]
final readonly class ShippedProfiles
{
    private const string LINES = 'profiles.listeners.shipped_creator.shipped.';

    public function __construct(private AccountProviderRegistry $providers) {}

    /**
     * The profile as this version ships it; none when it ships it no longer.
     *
     * @param  Profile  $profile
     * @return Option<ShippedVersion>
     */
    public function versionOf(Profile $profile): Option
    {
        foreach ($this->all() as $key => $data) {
            if ($key === $profile->shipped_key) {
                return new Some(Profile::versionOf($key, $data));
            }
        }

        return new None();
    }

    /**
     * Each shipped profile by its key.
     *
     * @return array<string, CreateProfileData>
     */
    public function all(): array
    {
        $providers = $this->providers->all();
        $first = $providers[0];
        $second = $providers[1] ?? $first;

        return [
            Profile::DEFAULT_KEY => self::shipped(
                'main_agent',
                $first,
                $first->models()->strong(),
                'medium',
                ProfileAccessData::from([
                    'canStartAgents' => true,
                    'canStartNativeAgents' => true,
                ]),
                isMainAgent: true,
            ),
            'ui-designer' => self::shipped('ui_designer', $first, $first->models()->strong(), 'xhigh'),
            'functional-designer' => self::shipped(
                'functional_designer',
                $second,
                $second->models()->strong(),
                'xhigh',
                ProfileAccessData::ofReader(),
            ),
            'reviewer' => self::shipped(
                'reviewer',
                $first,
                $first->models()->strong(),
                'xhigh',
                ProfileAccessData::ofReader(),
            ),
            'builder' => self::shipped('builder', $first, $first->models()->everyday(), 'medium'),
            'debugger' => self::shipped('debugger', $first, $first->models()->everyday(), 'high'),
            'researcher' => self::shipped(
                'researcher',
                $first,
                $first->models()->everyday(),
                'medium',
                ProfileAccessData::ofReader(),
            ),
            'quick-helper' => self::shipped(
                'quick_helper',
                $first,
                $first->models()->cheapest(),
                'medium',
            ),
        ];
    }

    /**
     * One shipped profile, with its name, line and brief from the language file.
     *
     * @param  string  $text  the key of its name, line and brief
     * @param  AccountProvider  $provider
     * @param  DriverModel  $model
     * @param  string  $effort
     * @param  ProfileAccessData  $access
     * @param  bool  $isMainAgent
     * @return CreateProfileData
     */
    private static function shipped(
        string $text,
        AccountProvider $provider,
        DriverModel $model,
        string $effort,
        ProfileAccessData $access = new ProfileAccessData(),
        bool $isMainAgent = false,
    ): CreateProfileData {
        return CreateProfileData::new(
            __(self::LINES."{$text}.name"),
            $provider,
            $model->key(),
            __(self::LINES."{$text}.brief"),
            $provider->models()->nearestEffortOf($effort)->key(),
            isMainAgent: $isMainAgent,
            access: $access,
            description: __(self::LINES."{$text}.line"),
        );
    }
}
