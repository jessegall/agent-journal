<?php

declare(strict_types=1);

namespace App\Deprecated\Settings\Commands\SwitchSettingGroup;

use App\Deprecated\Settings\Data\SettingsChange;
use App\Deprecated\Settings\Dtos\GroupReference;
use App\Deprecated\Settings\Enums\GroupSwitch;
use App\Deprecated\Settings\SettingCommand;

/**
 * Switches a group that can be switched off on or off, keeping its settings' values, or lets it follow its default.
 *
 * @extends SettingCommand<SettingsChange>
 *
 * @deprecated
 */
final readonly class SwitchSettingGroupCommand extends SettingCommand
{
    public function __construct(
        public GroupReference $group,
        public GroupSwitch $switch,
        public int $expectedRevision,
    ) {}
}
