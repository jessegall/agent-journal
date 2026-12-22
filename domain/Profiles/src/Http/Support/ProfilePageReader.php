<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Support;

use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Contracts\DriverEffort;
use App\Engine\Drivers\Contracts\DriverModel;
use App\Engine\Drivers\Enums\ToolType;
use App\Http\Actions\ReaderActionAddress;
use App\Engine\Options\Option;
use App\Http\Data\CreationOptionData;
use App\Http\Data\ReaderStateData;
use App\Mcp\Contracts\ToolIndex;
use Domain\Profiles\Commands\DeleteProfile\DeleteProfileCommand;
use Domain\Profiles\Data\ProfileAccessChoicesData;
use Domain\Profiles\Data\ProfileAgentData;
use Domain\Profiles\Data\ProfileChoiceData;
use Domain\Profiles\Data\ProfileDriverData;
use Domain\Profiles\Data\ProfileGrantChoicesData;
use Domain\Profiles\Data\ProfileImageData;
use Domain\Profiles\Data\ProfilePageData;
use Domain\Profiles\Data\ProfileTopData;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\Support\ProfileGrantRegistry;
use Domain\Toolkits\Contracts\ToolkitImageContract;
use Domain\Toolkits\Contracts\ToolkitsApi;
use Domain\Toolkits\ImageFilters;
use Illuminate\Support\Str;

/**
 * Reads what the page of a profile shows and changes in place.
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
    ) {}

    /**
     * The page of the profile.
     */
    public function read(Profile $profile): ProfilePageData
    {
        return ProfilePageData::from([
            'top' => self::topOf($profile),
            'agent' => $this->agentOf($profile),
            'image' => $this->imageOf($profile),
            'access' => $profile->access,
            'choices' => $this->choices(),
            'requirements' => $profile->requirements->items(),
            'isEditable' => ! $profile->isShipped(),
            'updateHref' => route('profiles.update', $profile->id),
            'deleteHref' => ReaderActionAddress::of(DeleteProfileCommand::class, $profile->id, [
                'notice' => __('profiles.actions.deleted'),
            ]),
        ]);
    }

    /**
     * The name, the brief, the number and the agents of the profile.
     */
    private static function topOf(Profile $profile): ProfileTopData
    {
        $agents = count($profile->agentActorIds());

        return ProfileTopData::from([
            'name' => $profile->name,
            'brief' => $profile->brief,
            'meta' => __('profiles.from_profile.with_meta', ['number' => $profile->number]),
            'agentsLabel' => trans_choice('profiles.profile_page.agents', $agents, ['count' => $agents]),
            'agentsHref' => route('profiles.agents', $profile->id),
        ]);
    }

    /**
     * What the profile runs on, with every driver.
     */
    private function agentOf(Profile $profile): ProfileAgentData
    {
        $drivers = [];

        foreach ($this->providers->all() as $provider) {
            $drivers[] = $provider->key() === $profile->driver->key()
                ? self::heldDriverOf($profile)
                : self::offeredDriverOf($provider);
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
        return self::driverOf($provider, self::choicesOf($provider->models()), self::choicesOf($provider->efforts()));
    }

    /**
     * The profile's driver; a model or an effort the driver no longer has stays offered while the profile holds it.
     */
    private static function heldDriverOf(Profile $profile): ProfileDriverData
    {
        $provider = $profile->driver;
        $models = self::choicesOf($provider->models());
        $efforts = self::choicesOf($provider->efforts());

        return self::driverOf(
            $provider,
            self::withHeld($models, $profile->model, $provider->modelLabel($profile->model)),
            self::withHeld($efforts, $profile->effort, $provider->effortLabel($profile->effort)),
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

        return [...$choices, ProfileChoiceData::from(['value' => $value, 'label' => $label])];
    }

    /**
     * The image the profile's agents start on, as a pick of every image; images are made on the Toolkits page.
     */
    private function imageOf(Profile $profile): ProfileImageData
    {
        $images = $this->toolkits->findMany(ImageFilters::all()->limit(self::IMAGE_LIMIT))->all();
        $picked = $profile->toolkit_image_id->flatMap(Option::fromArraysValue($images, ?));
        $bare = ProfileChoiceData::from(['value' => '', 'label' => __('profiles.image.bare')]);
        $choices = array_map(self::imageChoiceOf(...), array_values($images));

        return ProfileImageData::from([
            'value' => $profile->toolkit_image_id->getOrElse(''),
            'options' => [$bare, ...$choices],
            'imagesHref' => route('toolkits.images.index'),
            'state' => $picked->map(self::imageStateOf(...)),
        ]);
    }

    /**
     * An image as a choice of the pick.
     */
    private static function imageChoiceOf(ToolkitImageContract $image): ProfileChoiceData
    {
        return ProfileChoiceData::from(['value' => $image->id, 'label' => $image->name]);
    }

    /**
     * Where the build of the image stands.
     */
    private static function imageStateOf(ToolkitImageContract $image): ReaderStateData
    {
        return ReaderStateData::from(['label' => $image->status->label(), 'tone' => $image->status->tone()]);
    }

    /**
     * Everything a profile can allow.
     */
    private function choices(): ProfileAccessChoicesData
    {
        $tools = [];

        foreach (ToolType::cases() as $type) {
            if ($type->isNot(ToolType::Journal)) {
                $label = Str::ucfirst($type->label());
                $tools[] = ProfileChoiceData::from(['value' => $type->value, 'label' => $label]);
            }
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
            'grants' => $this->grantChoices(),
        ]);
    }

    /**
     * Each grant with what can be chosen of it.
     *
     * @return list<ProfileGrantChoicesData>
     */
    private function grantChoices(): array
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
                    $grant->options(),
                ),
            ]);
        }

        return $grants;
    }
}
