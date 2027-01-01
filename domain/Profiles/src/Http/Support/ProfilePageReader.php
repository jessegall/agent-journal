<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Support;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Domains\Contracts\WrittenText;
use App\Engine\Domains\Counted;
use App\Engine\Domains\QueryLimit;
use App\Engine\Drivers\Accounts\PresentProviders;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Contracts\DriverEffort;
use App\Engine\Drivers\Contracts\DriverModel;
use App\Engine\Drivers\Contracts\ToolIndex;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Instructions\Contracts\InstructionComposer;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Data\CreationOptionData;
use App\Http\Data\ShippedStateData;
use App\Http\Support\SafeMarkdown;
use App\Http\Support\ViewerTimeZone;
use Carbon\CarbonImmutable;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Profiles\Contracts\ProfileSkillReader;
use Domain\Profiles\Data\AddressRequestData;
use Domain\Profiles\Data\DriverChoiceData;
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
use Domain\Profiles\Data\ProfileOptionsData;
use Domain\Profiles\Data\ProfileOriginData;
use Domain\Profiles\Data\ProfilePageData;
use Domain\Profiles\Data\ProfileSkillsData;
use Domain\Profiles\Data\ProfileTopData;
use Domain\Profiles\Dto\ProfileCopy;
use Domain\Profiles\Dto\ProfileStart;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\Shipping\ShippedProfiles;
use Domain\Profiles\Support\AddressRequestReader;
use Domain\Profiles\Support\ProfileGrantRegistry;
use Domain\Profiles\Support\ProfileRunsOn;
use Domain\Toolkits\Contracts\ToolkitsApi;
use Domain\Toolkits\ImageFilters;
use Illuminate\Support\Str;

/**
 * Reads what the page of a profile, and that of a new one, shows and changes in place.
 */
final readonly class ProfilePageReader
{
    /**
     * The most images the pick offers at once, beside the picked one.
     */
    private const int IMAGE_LIMIT = 200;

    public function __construct(
        private ProfileRunsOn $runsOn,
        private ViewerTimeZone $zone,
        private PresentProviders $providers,
        private ToolIndex $tools,
        private ProfileGrantRegistry $grants,
        private ToolkitsApi $toolkits,
        private InstructionComposer $composer,
        private AddressRequestReader $addressRequests,
        private CurrentActor $current,
        private AgentsApi $agents,
        private ShippedProfiles $shipped,
        private Journal $journal,
        private ProfileChoiceSearch $search,
    ) {}

    /**
     * What the page shows of the profile itself.
     */
    public function read(Profile $profile): ProfilePageData
    {
        return ProfilePageData::from([
            'top' => $this->topOf($profile),
            'access' => $profile->access,
            'requirements' => $profile->requirements->items(),
            'isEditable' => ! $profile->isRemoved(),
            'skills' => $this->skillsOf($profile),
            'resetModels' => ProfileActionsData::resetOf($profile, 'choices'),
            'resetSkills' => ProfileActionsData::resetOf($profile, 'skills'),
            'shipped' => $this->shippedOf($profile),
        ]);
    }

    /**
     * What the form offers whatever the profile holds.
     */
    public function optionsOf(Profile $profile): ProfileOptionsData
    {
        return ProfileOptionsData::from([
            'choices' => $this->choices($profile->access),
            'placeholders' => $this->placeholders(),
            'updateHref' => route('profiles.update', $profile->id),
            'agentsHref' => route('profiles.agents', $profile->id),
        ]);
    }

    /**
     * The addresses agents requested for the profile that wait for a user.
     *
     * @param  Profile  $profile
     * @return list<AddressRequestData>
     */
    public function addressRequestsOf(Profile $profile): array
    {
        return $this->addressRequests->read($this->current->actor(), $profile->allWaitingAddressRequests());
    }

    /**
     * The mark of a changed shipped profile; none for one that stands as shipped or was removed.
     *
     * @param  Profile  $profile
     * @return Option<ShippedStateData>
     */
    private function shippedOf(Profile $profile): Option
    {
        if ($profile->isRemoved()) {
            return new None();
        }

        return ShippedStateData::of($profile, $profile->id, ProfileActionsData::shippedCommands());
    }

    /**
     * The skills of the profile; empty while no part of the journal has skills.
     */
    private function skillsOf(Profile $profile): ProfileSkillsData
    {
        foreach ($this->journal->extensions()->implementing(ProfileSkillReader::class)->make() as $reader) {
            return $reader->read($profile->id, words: $this->search->skillWords());
        }

        return ProfileSkillsData::from();
    }

    /**
     * The page of a new profile, which starts on the first driver with its first model and usual effort, and allowed
     * everything but child agents and grants; or with the values of the profile it starts from.
     *
     * @param  string  $createHref
     * @param  Option<string>  $startsFrom
     * @return NewProfileData
     */
    public function readNew(string $createHref, Option $startsFrom = new None()): NewProfileData
    {
        $values = [
            ...get_object_vars($this->startOfNew()),
            'access' => ProfileAccessData::ofNewProfile(),
            'placeholders' => $this->placeholders(),
            'createHref' => $createHref,
            'name' => WrittenText::EMPTY_TEXT,
            'description' => WrittenText::EMPTY_TEXT,
            'brief' => WrittenText::EMPTY_TEXT,
        ];

        foreach ($startsFrom as $profileId) {
            $profile = Profile::query()->offered()->findOrFail($profileId);
            $values = [...$values, ...get_object_vars($this->valuesOf($profile))];
        }

        return NewProfileData::from($values);
    }

    /**
     * What a new profile takes over from the one it starts from.
     *
     * @param  Profile  $profile
     * @return ProfileCopy
     */
    private function valuesOf(Profile $profile): ProfileCopy
    {
        $agent = $this->agentOf($profile);
        $choices = array_map(self::choiceOf(...), $agent->drivers);

        return new ProfileCopy(
            $agent,
            $profile->model,
            $profile->effort,
            $profile->access,
            $profile->name,
            $profile->description->getOrElse(WrittenText::EMPTY_TEXT),
            $profile->brief,
            $choices,
        );
    }

    /**
     * The driver's model and effort as a new profile is sent with them.
     */
    private static function choiceOf(ProfileDriverData $driver): DriverChoiceData
    {
        return DriverChoiceData::from([
            'driver' => $driver->value,
            'model' => $driver->model,
            'effort' => $driver->effort,
        ]);
    }

    /**
     * What a new profile runs on: what the first driver starts with.
     *
     * @return ProfileStart
     */
    private function startOfNew(): ProfileStart
    {
        $drivers = array_map(self::offeredDriverOf(...), $this->runsOn->providers());

        // Without a driver of the user the profile still has one to start on once an account is there.
        $first = $drivers[0] ?? self::offeredDriverOf($this->providers->named()[0]);

        $agent = ProfileAgentData::from([
            'driver' => $first->value,
            'drivers' => $drivers,
        ]);

        return new ProfileStart($agent, $first->models[0]->value, $first->defaultEffort);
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
     * The name, the line, the brief and the agents of the profile.
     */
    private function topOf(Profile $profile): ProfileTopData
    {
        return ProfileTopData::from([
            'name' => $profile->name,
            'description' => $profile->description,
            'brief' => $profile->brief,
            'briefHtml' => SafeMarkdown::htmlOf($profile->brief),
            'agentsLabel' => $this->agentsLabelOf($profile),
            'origin' => ProfileOriginData::ofProfile($profile, $this->shipped),
        ]);
    }

    /**
     * How many agents work by the profile, as the list behind it counts them, and how many child agents beside those.
     */
    private function agentsLabelOf(Profile $profile): string
    {
        $total = 0;
        $main = 0;

        foreach (array_chunk($profile->agentActorIds(), QueryLimit::RECORD_LIMIT) as $actorIds) {
            $filters = AgentFilters::forActors($actorIds)->listed()->ableToWork();

            $total += $this->agents->findMany($filters, new Counted())->sum();
            $main += $this->agents->findMany($filters->withoutStarted(), new Counted())->sum();
        }

        $children = $total - $main;
        $label = trans_choice('profiles.profile_page.agents', $main);

        if ($children === 0) {
            return $label;
        }

        return implode(' · ', [$label, trans_choice('profiles.profile_page.started_agents', $children)]);
    }

    /**
     * What the profile runs on: a row for each driver there is, with the choice the profile has for it.
     */
    public function agentOf(Profile $profile): ProfileAgentData
    {
        $choices = [];

        foreach ($profile->choices as $choice) {
            $choices[$choice->driver] = $choice;
        }

        $drivers = array_map(
            fn (AccountProvider $provider): ProfileDriverData => $this->withUsage(
                self::heldDriverOf($provider, $choices[$provider->key()]),
                $profile->driver->key(),
                $this->runsOn->driverOf($profile),
            ),
            $this->runsOn->providers(),
        );

        return ProfileAgentData::from([
            'driver' => $profile->driver->key(),
            'drivers' => $drivers,
        ]);
    }

    /**
     * The driver with that no usage is left there, and that agents run there instead of on the preferred one.
     *
     * @param  ProfileDriverData  $driver
     * @param  string  $preferred
     * @param  Option<AccountProvider>  $running
     * @return ProfileDriverData
     */
    private function withUsage(
        ProfileDriverData $driver,
        string $preferred,
        Option $running = new None(),
    ): ProfileDriverData {
        $usedUp = $this->runsOn->usedUpUntil();

        $until = Option::fromArraysValue($usedUp, $driver->value)->map($this->usedUpLine(...));

        $isStandIn = isset($usedUp[$preferred]) && ! isset($usedUp[$driver->value])
            && $running->filter(static fn (AccountProvider $provider): bool => $provider->key() === $driver->value)
                ->isDefined();

        return $driver->withUsage($until, $isStandIn);
    }

    /**
     * The words on that no usage is left until the time.
     */
    private function usedUpLine(CarbonImmutable $until): string
    {
        $time = $this->zone->timeOf($until)->isoFormat(__('profiles.profile_page.used_up_format'));

        return __('profiles.profile_page.used_up', ['time' => $time]);
    }

    /**
     * The driver with what it offers, on its first model and usual effort.
     */
    private static function offeredDriverOf(AccountProvider $provider): ProfileDriverData
    {
        $models = self::choicesOf($provider->models()->all());

        return self::driverOf(
            $provider,
            $models,
            self::choicesOf($provider->models()->efforts()),
            $models[0]->value,
            $provider->models()->defaultEffortKey(),
        );
    }

    /**
     * The driver with the profile's choice; a model or an effort the driver no longer has stays offered while the
     * profile holds it.
     */
    private static function heldDriverOf(AccountProvider $provider, DriverChoiceData $choice): ProfileDriverData
    {
        $models = self::choicesOf($provider->models()->all());
        $efforts = self::choicesOf($provider->models()->efforts());

        return self::driverOf(
            $provider,
            self::withHeld($models, $choice->model, $provider->models()->labelOf($choice->model)),
            self::withHeld($efforts, $choice->effort, $provider->models()->effortLabelOf($choice->effort)),
            $choice->model,
            $choice->effort,
        );
    }

    /**
     * The driver with the models and efforts it offers.
     *
     * @param  AccountProvider  $provider
     * @param  list<ProfileChoiceData>  $models
     * @param  list<ProfileChoiceData>  $efforts
     * @param  string  $model
     * @param  string  $effort
     * @return ProfileDriverData
     */
    private static function driverOf(
        AccountProvider $provider,
        array $models,
        array $efforts,
        string $model,
        string $effort,
    ): ProfileDriverData {
        return ProfileDriverData::from([
            'value' => $provider->key(),
            'label' => $provider->label(),
            'mark' => $provider->mark(),
            'models' => $models,
            'efforts' => $efforts,
            'defaultEffort' => $provider->models()->defaultEffortKey(),
            'model' => $model,
            'effort' => $effort,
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
     * The image the profile picked, as a pick of the first images there are or of those the words name; images are made
     * on the Toolkits page.
     */
    public function imageOf(Profile $profile): ProfileImageData
    {
        $words = $this->search->imageWords();
        $filters = ImageFilters::all()->limit(self::IMAGE_LIMIT);

        foreach ($words as $searched) {
            $filters = $filters->matching($searched);
        }

        $images = $this->toolkits->findMany($filters);

        foreach ($profile->toolkit_image_id as $pickedId) {
            $images = $images->union($this->toolkits->findManyById([$pickedId]));
        }

        $choices = ProfileImageChoiceData::collect($images->values()->all());

        $bare = ProfileImageChoiceData::bare();

        return ProfileImageData::from([
            'value' => $profile->toolkit_image_id->getOrElse($bare->value),
            'options' => [...$choices, $bare],
            'imagesHref' => route('toolkits.images.index'),
            'search' => $words,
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
