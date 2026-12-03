<?php

declare(strict_types=1);

namespace App\Settings\Commands\ResetSettingGroup;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Command;
use App\Settings\Data\SettingsChange;
use App\Settings\Dtos\GroupReference;
use App\Settings\Policies\SettingPolicy;

/**
 * Removes a group's stored switch so it follows its declared default again, keeping its settings' values.
 *
 * @extends Command<SettingsChange>
 */
#[Authorize(SettingPolicy::class, AccessType::Edit)]
final readonly class ResetSettingGroupCommand extends Command
{
    public function __construct(
        public GroupReference $group,
        public int $expectedRevision,
    ) {}
}
