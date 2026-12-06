<?php

declare(strict_types=1);

namespace App\Settings\Commands\DisableSettingGroup;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Settings\Data\SettingsChange;
use App\Settings\Dtos\GroupReference;
use App\Settings\Policies\SettingPolicy;
use App\Settings\SettingCommand;

/**
 * Switches off a group that can be switched off, keeping its settings' values.
 *
 * @extends SettingCommand<SettingsChange>
 */
#[Authorize(SettingPolicy::class, AccessType::Edit)]
final readonly class DisableSettingGroupCommand extends SettingCommand
{
    public function __construct(
        public GroupReference $group,
        public int $expectedRevision,
    ) {}
}
