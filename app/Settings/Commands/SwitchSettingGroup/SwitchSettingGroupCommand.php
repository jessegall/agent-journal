<?php

declare(strict_types=1);

namespace App\Settings\Commands\SwitchSettingGroup;

use App\Settings\Data\SettingsChange;
use App\Settings\Dtos\GroupReference;
use App\Settings\Enums\GroupSwitch;
use App\Settings\SettingCommand;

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
