<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Support;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\ActorIds;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Contracts\DriverEffort;
use App\Engine\Drivers\Contracts\DriverModel;
use App\Engine\Drivers\Contracts\ToolIndex;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Instructions\Contracts\InstructionComposer;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Data\CreationOptionData;
use App\Http\Data\PageActionData;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Profiles\Data\NewProfileData;
use Domain\Profiles\Data\ProfileAccessChoicesData;
use Domain\Profiles\Data\ProfileAccessData;
use Domain\Profiles\Data\ProfileActionsData;
use Domain\Profiles\Data\ProfileAgentData;
use Domain\Profiles\Data\ProfileChoiceData;
use Domain\Profiles\Data\ProfileDriverData;
use Domain\Profiles\Data\ProfileGrantChoicesData;
use Domain\Profiles\Data\ProfileImageChoiceData;
use Domain\Profiles\Data\ProfileImageData;
use Domain\Profiles\Data\ProfilePageData;
use Domain\Profiles\Data\ProfileTopData;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\Support\AddressRequestReader;
use Domain\Profiles\Support\ProfileGrantRegistry;
use Domain\Toolkits\Contracts\ToolkitsApi;
use Domain\Toolkits\ImageFilters;
use Illuminate\Support\Str;

/**
 * Reads what the page of a profile, and that of a new one, shows and changes in place.
 */
final readonly class ProfilePageReader
{
    /**
     * The most images the pick offers.
     */
    private const int IMAGE_LIMIT = 200;

    public function __construct(
        private AccountProviderRegistry $providers,
        private ToolIndex $tools,
        private ProfileGrantRegistry $grants,
        private ToolkitsApi $toolkits,
        private InstructionComposer $composer,
        private AddressRequestReader $addressRequests,
        private CurrentActor $current,
        private AgentsApi $agents,
    ) {}

    /**
     * The page of the profile.
     */
    public function read(Profile $profile): ProfilePageData
    {
        return ProfilePageData::from([
            'top' => $this->topOf($profile),
            'agent' => $this->agentOf($profile),
            'image' => $this->imageOf($profile->toolkit_image_id),
            'access' => $profile->access,
            'addressRequests' => $this->addressRequests->read(
                $this->current->actor(),
                $profile->allWaitingAddressRequests(),
            ),
            'choices' => $this->choices($profile->access),
            'requirements' => $profile->requirements->items(),
            'isEditable' => ! $profile->isShipped(),
            'updateHref' => route('profiles.update', $profile->id),
            'delete' => Option::when(
                ! $profile->isShipped(),
                static fn (): PageActionData => ProfileActionsData::deleteOf($profile),
            ),
        ]);
    }

    /**
     * The page of a new profile, which starts on the first driver with its first model and usual effort, on the bare
     * agent image, and allowed everything but child agents and grants.
     */
    public function readNew(): NewProfileData
    {
        return NewProfileData::from([
            'meta' => self::metaOf(Profile::upcomingNumber()),
            'agent' => $this->agentOfNew(),
            'image' => $this->imageOf(),
            'access' => ProfileAccessData::ofNewProfile(),
            'choices' => $this->choices(ProfileAccessData::ofNewProfile()),
            'placeholders' => $this->placeholders(),
            'createHref' => route('profiles.store'),
        ]);
    }

    /**
     * The line that names a profile by its number.
     */
    private static function metaOf(int $number): string
    {
        return __('profiles.from_profile.with_meta', ['number' => $number]);
    }

    /**
     * What a new profile runs on: what the first driver starts with.
     */
    private function agentOfNew(): ProfileAgentData
    {
        $drivers = array_map(self::offeredDriverOf(...), $this->providers->all());
        $first = $drivers[0];

        return ProfileAgentData::from([
            'driver' => $first->value,
            'model' => $first->models[0]->value,
            'effort' => $first->defaultEffort,
            'drivers' => $drivers,
        ]);
    }

    /**
     * What a brief can name, which the journal fills in for each agent.
     *
     * @return list<ProfileChoiceData>
     */
    private function placeholders(): array
    {
        $placeholders = [];

        foreach ($this->composer->placeholderDescriptions() as $name => $description) {
            $placeholders[] = ProfileChoiceData::from([
                'value' => $name,
                'label' => $description,
            ]);
        }

        return $placeholders;
    }

    /**
     * The name, the brief, the number and the agents of the profile.
     */
    private function topOf(Profile $profile): ProfileTopData
    {

        return ProfileTopData::from([
            'name' => $profile->name,
            'brief' => $profile->brief,
            'meta' => self::metaOf($profile->number),
            'agentsLabel' => $this->agentsLabelOf($profile),
            'agentsHref' => route('profiles.agents', $profile->id),
        ]);
    }

    /**
     * How many agents work by the profile, as the list behind it counts them, and how many child agents beside those.
     */
    private function agentsLabelOf(Profile $profile): string
    {
        $filters = AgentFilters::forActors($profile->agentActorIds())->listed();
        $total = count($this->agents->findMany($filters, new ActorIds()));
        $main = count($this->agents->findMany($filters->withoutStarted(), new ActorIds()));
        $children = $total - $main;
        $label = trans_choice('profiles.profile_page.agents', $main);

        if ($children === 0) {
            return $label;
        }

        return implode(' · ', [$label, trans_choice('profiles.profile_page.started_agents', $children)]);
    }

    /**
     * What the profile runs on, with every driver.
     */
    private function agentOf(Profile $profile): ProfileAgentData
    {
        $drivers = [];

        foreach ($this->providers->all() as $provider) {
            if ($provider->equals($profile->driver)) {
                $drivers[] = self::heldDriverOf($profile);
            } else {
                $drivers[] = self::offeredDriverOf($provider);
            }
        }

        return ProfileAgentData::from([
            'driver' => $profile->driver->key(),
            'model' => $profile->model,
            'effort' => $profile->effort,
            'drivers' => $drivers,
        ]);
    }

    /**
     * The driver with what it offers.
     */
    private static function offeredDriverOf(AccountProvider $provider): ProfileDriverData
    {
        return self::driverOf($provider, self::choicesOf($provider->models()->all()), self::choicesOf($provider->models()->efforts()));
    }

    /**
     * The profile's driver; a model or an effort the driver no longer has stays offered while the profile holds it.
     */
    private static function heldDriverOf(Profile $profile): ProfileDriverData
    {
        $provider = $profile->driver;
        $models = self::choicesOf($provider->models()->all());
        $efforts = self::choicesOf($provider->models()->efforts());

        return self::driverOf(
            $provider,
            self::withHeld($models, $profile->model, $provider->models()->labelOf($profile->model)),
            self::withHeld($efforts, $profile->effort, $provider->models()->effortLabelOf($profile->effort)),
        );
    }

    /**
     * The driver with the models and efforts it offers.
     *
     * @param  AccountProvider  $provider
     * @param  list<ProfileChoiceData>  $models
     * @param  list<ProfileChoiceData>  $efforts
     * @return ProfileDriverData
     */
    private static function driverOf(AccountProvider $provider, array $models, array $efforts): ProfileDriverData
    {
        return ProfileDriverData::from([
            'value' => $provider->key(),
            'label' => $provider->label(),
            'models' => $models,
            'efforts' => $efforts,
            'defaultEffort' => $provider->models()->defaultEffort()->key(),
        ]);
    }

    /**
     * Models or efforts as choices.
     *
     * @param  list<DriverModel|DriverEffort>  $choices
     * @return list<ProfileChoiceData>
     */
    private static function choicesOf(array $choices): array
    {
        return array_map(
            static fn (DriverModel|DriverEffort $choice): ProfileChoiceData => ProfileChoiceData::from([
                'value' => $choice->key(),
                'label' => $choice->label(),
            ]),
            $choices,
        );
    }

    /**
     * The choices with the held value at their end when they lack it.
     *
     * @param  list<ProfileChoiceData>  $choices
     * @param  string  $value
     * @param  string  $label
     * @return list<ProfileChoiceData>
     */
    private static function withHeld(array $choices, string $value, string $label): array
    {
        if (in_array($value, array_column($choices, 'value'), true)) {
            return $choices;
        }

        return [
            ...$choices,
            ProfileChoiceData::from([
                'value' => $value,
                'label' => $label,
            ]),
        ];
    }

    /**
     * The image picked, as a pick of every image; images are made on the Toolkits page.
     *
     * @param  Option<string>  $picked
     * @return ProfileImageData
     */
    private function imageOf(Option $picked = new None()): ProfileImageData
    {
        $images = $this->toolkits->findMany(ImageFilters::all()->limit(self::IMAGE_LIMIT))->all();
        $choices = ProfileImageChoiceData::collect(array_values($images));

        $bare = ProfileImageChoiceData::bare();

        return ProfileImageData::from([
            'value' => $picked->getOrElse($bare->value),
            'options' => [...$choices, $bare],
            'imagesHref' => route('toolkits.images.index'),
        ]);
    }

    /**
     * Everything a profile with this access can allow.
     */
    private function choices(ProfileAccessData $access): ProfileAccessChoicesData
    {
        $tools = [];

        foreach (ToolType::cases() as $type) {
            if ($type->is(ToolType::Journal)) {
                continue;
            }

            $label = Str::ucfirst($type->label());

            $tools[] = ProfileChoiceData::from([
                'value' => $type->value,
                'label' => $label,
            ]);
        }

        $journalTools = array_map(
            static fn (string $name): ProfileChoiceData => ProfileChoiceData::from([
                'value' => $name,
                'label' => $name,
            ]),
            $this->tools->names(),
        );

        return ProfileAccessChoicesData::from([
            'tools' => $tools,
            'journalTools' => $journalTools,
            'grants' => $this->grantChoices($access),
        ]);
    }

    /**
     * Each grant with what can be chosen of it.
     *
     * @param  ProfileAccessData  $access
     * @return list<ProfileGrantChoicesData>
     */
    private function grantChoices(ProfileAccessData $access): array
    {
        $grants = [];

        foreach ($this->grants->all() as $key => $grant) {
            $grants[] = ProfileGrantChoicesData::from([
                'key' => $key,
                'label' => $grant->label(),
                'options' => array_map(
                    static fn (CreationOptionData $option): ProfileChoiceData => ProfileChoiceData::from([
                        'value' => $option->value,
                        'label' => $option->label,
                    ]),
                    $grant->options($access->chosenOf($key)),
                ),
            ]);
        }

        return $grants;
    }
}
