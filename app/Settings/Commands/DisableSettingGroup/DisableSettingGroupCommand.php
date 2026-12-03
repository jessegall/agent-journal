<?php

declare(strict_types=1);

namespace App\Settings\Commands\DisableSettingGroup;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Command;
use App\Settings\Dtos\GroupReference;
use App\Settings\Data\SettingsChange;
use App\Settings\Policies\SettingPolicy;

/**
 * Switches off a group that can be switched off, keeping its settings' values.
 *
 * @extends Command<SettingsChange>
 */
#[Authorize(SettingPolicy::class, AccessType::Edit)]
final readonly class DisableSettingGroupCommand extends Command
{
    public function __construct(
        public GroupReference $group,
        public int $expectedRevision,
    ) {}
}
