<?php

declare(strict_types=1);

namespace App\Settings\Setting;

use App\Agents\Enums\AccessType;
use App\Http\Navigation\Contracts\GroupDeclaration;
use App\Records\Models\SettingsRecord;
use App\Resolvers\Records\SettingsRecordResolver;
use App\Settings\Contracts\CatalogueValue;
use App\Settings\Contracts\Setting;
use App\Settings\Contracts\SettingsCatalogue as SettingsCatalogueContract;
use App\Settings\Data\InvalidValueData;
use App\Settings\Data\PlainGroupAvailabilityData;
use App\Settings\Data\SettingData;
use App\Settings\Data\SettingGroupData;
use App\Settings\Data\SettingIdentityData;
use App\Settings\Data\SettingsCatalogueData;
use App\Settings\Data\ToggleGroupAvailabilityData;
use App\Settings\Declarations\ToggleGroup;
use App\Settings\Enums\GroupAvailability;
use App\Settings\Enums\SettingAvailability;
use App\Settings\Enums\SettingSource;
use App\Settings\Exceptions\SettingsOwnerUnknown;
use App\Settings\Exceptions\SettingStorageInvalid;
use App\Settings\Storage\EncodedEntry;
use App\Support\Resolver\Attributes\Resolver;
use App\Support\Storage\SettingsDocument;
use Illuminate\Contracts\Auth\Access\Gate;
use PhpOption\Option;
use Spatie\LaravelData\Optional;

/**
 * Builds one owner's catalogue from a single read of its record, for an actor the access policy allows. A stored value
 * its setting does not accept is shown as invalid with its address, so it can be reset; the rest stay readable.
 */
final readonly class SettingsCatalogue implements SettingsCatalogueContract
{
    public const string TITLE = 'Settings';

    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private SettingsRecordResolver $record,

        // ----------[ Dependencies ]----------

        private Gate $gate,
        private SettingRegistry $registry,
        private SettingCodec $codec,

    ) {}

    public function owner(string $owner): SettingsCatalogueData
    {
        $this->gate->authorize(AccessType::Edit->ability(), SettingsRecord::class);

        if (! $this->hasOwnerDefinition($owner)) {
            throw SettingsOwnerUnknown::for($owner);
        }

        return $this->catalogueOf($owner, $this->record->sharedRuntimeForOwner($owner)->optional()->resolve());
    }

    public function everyOwner(): array
    {
        $this->gate->authorize(AccessType::Edit->ability(), SettingsRecord::class);
        $owners = array_keys($this->registry->definitions());
        $records = $this->record->sharedRuntimeForOwners($owners)->resolve();

        return array_map(
            fn (string $owner) => $this->catalogueOf($owner, Option::fromArraysValue($records, $owner)),
            $owners,
        );
    }

    /**
     * @param  Option<SettingsRecord>  $record
     */
    private function catalogueOf(string $owner, Option $record): SettingsCatalogueData
    {
        $document = $record->map(
            fn (SettingsRecord $found) => $found->document,
        )->getOrCall(SettingsDocument::empty(...));

        $groups = $this->registry->definition($owner)->groups();

        return SettingsCatalogueData::from([
            'owner' => $owner,
            'title' => self::TITLE,
            'revision' => $record->map(fn (SettingsRecord $found) => $found->revision)->getOrElse(0),
            'groups' => array_map(
                fn (GroupDeclaration $group) => $this->group($owner, $group, $document),
                $groups,
            ),
        ]);
    }

    private function group(string $owner, GroupDeclaration $group, SettingsDocument $document): SettingGroupData
    {
        $state = $this->state($group, $owner, $document);

        $availability = $this->availability($group, $state);

        return SettingGroupData::from([
            'identity' => $this->identity($owner, $group->key()),
            'label' => $group->label(),
            'description' => $group->description(),
            'availability' => $availability,
            'settings' => array_map(
                fn (Setting $setting) => $this->setting($owner, $setting, $state, $document),
                $group->settings(),
            ),
        ]);
    }

    /**
     * Whether the group is on, off, or has a stored switch that is not a boolean.
     */
    private function toggleState(string $owner, ToggleGroup $group, SettingsDocument $document): GroupAvailability
    {
        try {
            $enabled = $document->toggle($group->key)
                ->map(fn (EncodedEntry $toggle) => $this->codec->decodeToggle($owner, $group, $toggle->value))
                ->getOrElse($group->isDefaultEnabled);
        } catch (SettingStorageInvalid) {
            return GroupAvailability::Invalid;
        }

        if ($enabled) {
            return GroupAvailability::Enabled;
        }

        return GroupAvailability::Disabled;
    }

    private function setting(
        string $owner,
        Setting $setting,
        GroupAvailability $groupState,
        SettingsDocument $document,
    ): SettingData {
        $stored = $document->setting($setting->key());

        return SettingData::from([
            'identity' => $this->identity($owner, $setting->key()),
            'label' => $setting->label(),
            'description' => $setting->description(),
            'type' => $setting->type(),
            'source' => $stored->isDefined() ? SettingSource::Override : SettingSource::Default,
            'availability' => match ($groupState) {
                GroupAvailability::Disabled => SettingAvailability::GroupDisabled,
                GroupAvailability::Invalid => SettingAvailability::GroupInvalid,
                default => SettingAvailability::Available,
            },
            'default' => $setting->catalogueValue($setting->isEnabledByDefault()),
            'constraints' => $setting->catalogueConstraints(),
            'configured' => $stored->map(
                fn (EncodedEntry $entry) => $this->configured($owner, $setting, $entry),
            )->getOrCall(Optional::create(...)),
        ]);
    }

    /**
     * The stored value when the setting accepts it, otherwise a marker that names nothing of what was stored.
     */
    private function configured(string $owner, Setting $setting, EncodedEntry $entry): CatalogueValue
    {
        try {
            return $setting->catalogueValue($setting->valueDecodedBy($this->codec, $owner, $entry->value));
        } catch (SettingStorageInvalid) {
            return InvalidValueData::from([]);
        }
    }

    private function identity(string $owner, string $key): SettingIdentityData
    {
        return SettingIdentityData::of($owner, $key);
    }

    private function state(GroupDeclaration $group, string $owner, SettingsDocument $document): GroupAvailability
    {
        if (! $this->isToggleGroup($group)) {
            return GroupAvailability::Always;
        }

        return $this->toggleState(
            $owner,
            $group,
            $document,
        );
    }

    private function availability(
        GroupDeclaration $group,
        GroupAvailability $state,
    ): PlainGroupAvailabilityData|ToggleGroupAvailabilityData {
        if ($this->isToggleGroup($group)) {
            return ToggleGroupAvailabilityData::from([
                'state' => $state,
                'isDefaultEnabled' => $group->isDefaultEnabled,
            ]);
        }

        return PlainGroupAvailabilityData::from([]);
    }

    /** @phpstan-assert-if-true ToggleGroup $group */
    private function isToggleGroup(GroupDeclaration $group): bool
    {
        return $group instanceof ToggleGroup;
    }

    private function hasOwnerDefinition(string $owner): bool
    {
        return array_key_exists($owner, $this->registry->definitions());
    }
}
