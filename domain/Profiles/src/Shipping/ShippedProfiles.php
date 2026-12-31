<?php

declare(strict_types=1);

namespace Domain\Profiles\Shipping;

use App\Engine\Attributes\KeyedByName;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Domains\Dto\ShippedVersion;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Contracts\DriverModel;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Profiles\Contracts\ProfileSkillReader;
use Domain\Profiles\Contracts\ShippedProfile;
use Domain\Profiles\Contracts\ShippedProfileSource;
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

    public function __construct(private AccountProviderRegistry $providers, private Journal $journal) {}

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
     * The name of what brought the profile; none for one of the journal or of a user.
     *
     * @param  Profile  $profile
     * @return Option<string>
     */
    public function broughtByOf(Profile $profile): Option
    {
        foreach ($this->sourced() as $shipped) {
            if ($shipped->key() === $profile->shipped_key) {
                return new Some($shipped->broughtBy());
            }
        }

        return new None();
    }

    /**
     * Each shipped profile by its key.
     *
     * @return array<string, CreateProfileData>
     */
    #[KeyedByName('the key of each shipped profile')]
    public function all(): array
    {
        $providers = $this->providers->all();
        $first = $providers[0];
        $second = $providers[1] ?? $first;

        return [
            ...$this->broughtBy($first),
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
                skillIds: $this->skillIdsOf('functional-design'),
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
     * The profiles other domains ship, which run the everyday model of the provider.
     *
     * @param  AccountProvider  $provider
     * @return array<string, CreateProfileData>
     */
    private function broughtBy(AccountProvider $provider): array
    {
        $model = $provider->models()->everyday();
        $profiles = [];

        foreach ($this->sourced() as $profile) {
            $profiles[$profile->key()] = CreateProfileData::new(
                $profile->name(),
                $provider,
                $model->key(),
                $profile->brief(),
                $provider->models()->nearestEffortKeyOf('medium'),
                access: $profile->access(),
                description: $profile->description(),
            );
        }

        return $profiles;
    }

    /**
     * The shipped skill its agents read first; none without a domain that has skills.
     *
     * @param  string  $key
     * @return list<string>
     */
    private function skillIdsOf(string $key): array
    {
        foreach ($this->journal->extensions()->implementing(ProfileSkillReader::class)->make() as $skills) {
            return $skills->shippedIdsOf($key);
        }

        return [];
    }

    /**
     * The profiles other domains ship now.
     *
     * @return list<ShippedProfile>
     */
    private function sourced(): array
    {
        return once($this->readSourced(...));
    }

    /**
     * The profiles supplied by the enabled extensions.
     *
     * @return list<ShippedProfile>
     */
    private function readSourced(): array
    {
        $sources = $this->journal->extensions()->implementing(ShippedProfileSource::class)->make();
        $shipped = array_map(static fn (ShippedProfileSource $source): array => $source->profiles(), $sources);

        return array_merge([], ...$shipped);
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
     * @param  list<string>  $skillIds  the skills its agents read first
     * @return CreateProfileData
     */
    private static function shipped(
        string $text,
        AccountProvider $provider,
        DriverModel $model,
        string $effort,
        ProfileAccessData $access = new ProfileAccessData(),
        bool $isMainAgent = false,
        array $skillIds = [],
    ): CreateProfileData {
        return CreateProfileData::new(
            __(self::LINES."{$text}.name"),
            $provider,
            $model->key(),
            __(self::LINES."{$text}.brief"),
            $provider->models()->nearestEffortKeyOf($effort),
            isMainAgent: $isMainAgent,
            access: $access,
            description: __(self::LINES."{$text}.line"),
            skillIds: $skillIds,
        );
    }
}
