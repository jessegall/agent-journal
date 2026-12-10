<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Declarations;

use App\Deprecated\Http\Navigation\Contracts\NavigationProvider;
use App\Deprecated\Http\Navigation\Declarations\DomainClient;
use App\Deprecated\Http\Navigation\Declarations\NavigationItem;
use App\Engine\Pages\Enums\Icon;
use App\Deprecated\Http\Requests\Log\Data\RequestHeaderData;
use App\Deprecated\Http\Requests\Log\Data\RequestLogEntryData;
use App\Deprecated\Http\Requests\Log\Data\RequestLogListItemData;
use App\Deprecated\Http\Requests\Log\Data\RequestLogPageData;
use App\Deprecated\Http\Requests\Log\Data\RequestLogPageInput;
use App\Deprecated\Http\Requests\Services\Data\ServiceListItemData;
use App\Deprecated\Http\Requests\Services\Data\ServiceLogData;
use App\Deprecated\Http\Requests\Services\Data\ServiceLogInput;
use App\Deprecated\Http\Requests\Services\Data\ServiceCountData;
use App\Deprecated\Http\Requests\Services\Data\ServicesPageData;
use App\Deprecated\Http\Requests\Services\Data\ServiceSummaryData;
use App\Deprecated\Http\Requests\Services\Enums\ServiceGroup;
use App\Deprecated\Records\Contracts\TypeProvider;
use App\Deprecated\Settings\Data\BooleanValueData;
use App\Deprecated\Settings\Data\DecimalConstraintsData;
use App\Deprecated\Settings\Data\DecimalValueData;
use App\Deprecated\Settings\Data\IntegerChoiceConstraintsData;
use App\Deprecated\Settings\Data\IntegerChoiceOptionData;
use App\Deprecated\Settings\Data\IntegerChoiceValueData;
use App\Deprecated\Settings\Data\IntegerConstraintsData;
use App\Deprecated\Settings\Data\IntegerValueData;
use App\Deprecated\Settings\Data\InvalidValueData;
use App\Deprecated\Settings\Data\PlainGroupAvailabilityData;
use App\Deprecated\Settings\Data\SettingData;
use App\Deprecated\Settings\Data\SettingGroupData;
use App\Deprecated\Settings\Data\SettingIdentityData;
use App\Deprecated\Settings\Data\SettingsCatalogueData;
use App\Deprecated\Settings\Data\StringChoiceConstraintsData;
use App\Deprecated\Settings\Data\StringChoiceOptionData;
use App\Deprecated\Settings\Data\StringChoiceValueData;
use App\Deprecated\Settings\Data\StringConstraintsData;
use App\Deprecated\Settings\Data\StringValueData;
use App\Deprecated\Settings\Data\ToggleGroupAvailabilityData;
use App\Deprecated\Settings\Enums\GroupAvailability;
use App\Deprecated\Settings\Enums\SettingAvailability;
use App\Deprecated\Settings\Enums\SettingSource;
use App\Deprecated\Settings\Enums\SettingsOutcome;
use App\Deprecated\Settings\Enums\SettingTarget;
use App\Deprecated\Settings\Enums\SettingType;

/**
 * The page Core's Settings declares, for the owner alone, at /settings: every owner's settings as groups, with saving a
 * group's edited values, resetting its changed ones and switching a group on or off.
 *
 * @deprecated
 */
final class SettingPageCatalogue implements NavigationProvider, TypeProvider
{
    public function navigation(): array
    {
        return [
            NavigationItem::link('settings', 'Settings', 'settings.settings', Icon::Settings, position: 90),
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
            RequestLogPageData::class,
            RequestLogPageInput::class,
            RequestLogListItemData::class,
            ServiceGroup::class,
            ServiceLogData::class,
            ServiceLogInput::class,
            ServiceListItemData::class,
            ServicesPageData::class,
            ServiceCountData::class,
            ServiceSummaryData::class,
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
