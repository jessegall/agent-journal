<?php

declare(strict_types=1);

namespace App\Settings\Commands\SwitchSettingGroup;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Settings\Data\SettingsChange;
use App\Settings\Dtos\GroupReference;
use App\Settings\Enums\GroupSwitch;
use App\Settings\Policies\SettingPolicy;
use App\Settings\SettingCommand;

/**
 * Switches a group that can be switched off on or off, keeping its settings' values, or lets it follow its default.
 *
 * @extends SettingCommand<SettingsChange>
 */
#[HandledBy(SwitchSettingGroupHandler::class)]
#[Authorize(SettingPolicy::class, AccessType::Edit)]
final readonly class SwitchSettingGroupCommand extends SettingCommand
{
    public function __construct(
        public GroupReference $group,
        public GroupSwitch $switch,
        public int $expectedRevision,
    ) {}
}
