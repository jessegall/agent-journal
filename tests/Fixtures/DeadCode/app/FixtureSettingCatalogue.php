<?php

declare(strict_types=1);

namespace App;

use App\Deprecated\Settings\Declarations\StringSetting;

final readonly class FixtureSettingCatalogue
{
    public StringSetting $readSetting;

    public StringSetting $unreadSetting;

    public function __construct()
    {
        $this->readSetting = StringSetting::make('read_setting', 'Read setting', 'Default');
        $this->unreadSetting = StringSetting::make('unread_setting', 'Unread setting', 'Default');
    }
}
