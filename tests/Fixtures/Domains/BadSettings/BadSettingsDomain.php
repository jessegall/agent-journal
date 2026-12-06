<?php

declare(strict_types=1);

namespace Tests\Fixtures\Domains\BadSettings;

use App\Settings\Contracts\SettingsDefinition;
use App\Settings\Contracts\SettingsProvider;
use App\Settings\Declarations\SettingGroup;
use App\Settings\Declarations\StringSetting;
use App\Domains\Domain;
use App\Support\NamespaceExports;
use Tests\Fixtures\Settings\SettingsList;

final class BadSettingsDomain extends Domain implements SettingsProvider
{
    public function description(): string
    {
        return 'A fixture domain whose setting key is not allowed.';
    }

    public function requires(): array
    {
        return [];
    }

    public function exports(): NamespaceExports
    {
        return NamespaceExports::make()->build();
    }

    public function settings(): SettingsDefinition
    {
        return new SettingsList(
            [SettingGroup::make('service', 'Desk', [StringSetting::make('Greeting', 'Greeting', 'Welcome')])],
        );
    }
}
