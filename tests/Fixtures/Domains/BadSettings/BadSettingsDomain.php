<?php

declare(strict_types=1);

namespace Tests\Fixtures\Domains\BadSettings;

use App\Engine\Domains\DependencyDeclaration;
use App\Deprecated\Settings\Contracts\SettingsDefinition;
use App\Deprecated\Settings\Contracts\SettingsProvider;
use App\Deprecated\Settings\Declarations\SettingGroup;
use App\Deprecated\Settings\Declarations\StringSetting;
use App\Deprecated\Domains\Domain;
use Tests\Fixtures\Settings\SettingsList;

final class BadSettingsDomain extends Domain implements SettingsProvider
{
    public function description(): string
    {
        return 'A fixture domain whose setting key is not allowed.';
    }

    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration();
    }

    public function settings(): SettingsDefinition
    {
        return new SettingsList(
            [SettingGroup::make('service', 'Desk', [StringSetting::make('Greeting', 'Greeting', 'Welcome')])],
        );
    }
}
