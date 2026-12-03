<?php

declare(strict_types=1);

namespace App\Http\Pages;

use App\Http\Loaders\Settings\RequestLogEntryLoader;
use App\Http\Loaders\Settings\RequestLogPageLoader;
use App\Http\Loaders\Settings\ServiceLogLoader;
use App\Http\Loaders\Settings\ServicesLoader;
use App\Http\Navigation\Contracts\LoaderProvider;
use App\Http\Navigation\Contracts\NavigationProvider;
use App\Http\Navigation\Declarations\DomainClient;
use App\Http\Navigation\Declarations\Loader;
use App\Http\Navigation\Declarations\NavigationItem;
use App\Http\Navigation\Enums\Icon;
use App\Http\Requests\Log\Data\RequestHeaderData;
use App\Http\Requests\Log\Data\RequestLogEntryInput;
use App\Http\Requests\Log\Data\RequestLogPageData;
use App\Http\Requests\Log\Data\RequestLogPageInput;
use App\Http\Requests\Log\Data\RequestLogRowData;
use App\Http\Requests\Log\Resources\RequestLogEntryData;
use App\Http\Requests\Services\Data\ServiceLogData;
use App\Http\Requests\Services\Data\ServiceLogInput;
use App\Http\Requests\Services\Data\ServiceRowData;
use App\Http\Requests\Services\Data\ServicesInput;
use App\Http\Requests\Services\Data\ServicesPageData;
use App\Http\Requests\Services\Enums\ServiceGroup;
use App\Records\Contracts\TypeProvider;
use App\Settings\Data\BooleanValueData;
use App\Settings\Data\DecimalConstraintsData;
use App\Settings\Data\DecimalValueData;
use App\Settings\Data\IntegerChoiceConstraintsData;
use App\Settings\Data\IntegerChoiceOptionData;
use App\Settings\Data\IntegerChoiceValueData;
use App\Settings\Data\IntegerConstraintsData;
use App\Settings\Data\IntegerValueData;
use App\Settings\Data\InvalidValueData;
use App\Settings\Data\PlainGroupAvailabilityData;
use App\Settings\Data\SettingData;
use App\Settings\Data\SettingGroupData;
use App\Settings\Data\SettingIdentityData;
use App\Settings\Data\SettingsCatalogueData;
use App\Settings\Data\StringChoiceConstraintsData;
use App\Settings\Data\StringChoiceOptionData;
use App\Settings\Data\StringChoiceValueData;
use App\Settings\Data\StringConstraintsData;
use App\Settings\Data\StringValueData;
use App\Settings\Data\ToggleGroupAvailabilityData;
use App\Settings\Enums\GroupAvailability;
use App\Settings\Enums\SettingAvailability;
use App\Settings\Enums\SettingSource;
use App\Settings\Enums\SettingsOutcome;
use App\Settings\Enums\SettingTarget;
use App\Settings\Enums\SettingType;
use App\Settings\SettingsOwnerCheck;

/**
 * The page Core's Settings declares, for the owner alone, at /settings: every owner's settings as groups, with saving a
 * group's edited values, resetting its changed ones and switching a group on or off.
 */
final class SettingsPages implements LoaderProvider, NavigationProvider, TypeProvider
{
    public function navigation(): array
    {
        return [
            NavigationItem::link('settings', 'Settings', 'settings.settings', Icon::Settings, position: 90)
                ->visibleWhen(SettingsOwnerCheck::class),
        ];
    }

    /**
     * The data classes and enums these pages own, generated in the settings module.
     */
    public function types(): array
    {
        return [
            BooleanValueData::class,
            DecimalConstraintsData::class,
            DecimalValueData::class,
            IntegerChoiceConstraintsData::class,
            IntegerChoiceOptionData::class,
            IntegerChoiceValueData::class,
            IntegerConstraintsData::class,
            IntegerValueData::class,
            InvalidValueData::class,
            PlainGroupAvailabilityData::class,
            SettingData::class,
            SettingGroupData::class,
            SettingIdentityData::class,
            SettingsCatalogueData::class,
            StringChoiceConstraintsData::class,
            StringChoiceOptionData::class,
            StringChoiceValueData::class,
            StringConstraintsData::class,
            StringValueData::class,
            ToggleGroupAvailabilityData::class,
            GroupAvailability::class,
            SettingAvailability::class,
            SettingSource::class,
            SettingTarget::class,
            SettingType::class,
            SettingsOutcome::class,
            RequestHeaderData::class,
            RequestLogEntryData::class,
            RequestLogEntryInput::class,
            RequestLogPageData::class,
            RequestLogPageInput::class,
            RequestLogRowData::class,
            ServiceGroup::class,
            ServiceLogData::class,
            ServiceLogInput::class,
            ServiceRowData::class,
            ServicesInput::class,
            ServicesPageData::class,
        ];
    }

    /**
     * The request log's reads, for the owner alone, as the Settings page's Diagnostics section shows them.
     */
    public function loaders(): array
    {
        return [
            Loader::make('request-log', RequestLogPageLoader::class)->visibleWhen(SettingsOwnerCheck::class),
            Loader::make('request-log-entry', RequestLogEntryLoader::class)->visibleWhen(SettingsOwnerCheck::class),
            Loader::make('services', ServicesLoader::class)->visibleWhen(SettingsOwnerCheck::class),
            Loader::make('service-log', ServiceLogLoader::class)->visibleWhen(SettingsOwnerCheck::class),
        ];
    }

    /**
     * The settings page under its own key, settings, as checked with the domains' declarations.
     */
    public function declarations(): DomainClient
    {
        return DomainClient::ofCore($this, 'Settings', 'settings');
    }
}
