<?php

declare(strict_types=1);

namespace App\Deprecated\Settings\Commands\SetSetting;

use App\Deprecated\Settings\Contracts\SettingValue;
use App\Deprecated\Settings\Data\SettingsChange;
use App\Deprecated\Settings\Dtos\SettingReference;
use App\Deprecated\Settings\SettingCommand;

/**
 * Stores a setting's value, or its chosen option, as the owner's next revision, or lets it follow its default again.
 *
 * @extends SettingCommand<SettingsChange>
 *
 * @deprecated
 */
final readonly class SetSettingCommand extends SettingCommand
{
    public function __construct(
        public SettingReference $setting,
        public SettingValue $value,
        public int $expectedRevision,
    ) {}
}
