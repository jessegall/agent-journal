<?php

declare(strict_types=1);

namespace Tests\Fixtures\Domains\SettingDeclaration;

use App\Deprecated\Settings\Contracts\SettingsDefinition;
use App\Deprecated\Settings\Declarations\SettingGroup;
use App\Deprecated\Settings\Declarations\StringSetting;

/**
 * A fixture definition that counts how often it is built.
 */
final class GreetingDefinition implements SettingsDefinition
{
    public static int $built = 0;

    public readonly StringSetting $greeting;

    public readonly SettingGroup $service;

    public function __construct()
    {
        self::$built++;
        $this->greeting = StringSetting::make('greeting', 'Greeting', 'Welcome');
        $this->service = SettingGroup::make('service', 'Desk', [$this->greeting]);
    }

    public function groups(): array
    {
        return [$this->service];
    }
}
