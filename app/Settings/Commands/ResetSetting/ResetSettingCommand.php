<?php

declare(strict_types=1);

namespace App\Settings\Commands\ResetSetting;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Settings\Data\SettingsChange;
use App\Settings\Dtos\SettingReference;
use App\Settings\Policies\SettingPolicy;
use App\Settings\SettingCommand;

/**
 * Removes a setting's override so it follows its declared default again.
 *
 * @extends SettingCommand<SettingsChange>
 */
#[Authorize(SettingPolicy::class, AccessType::Edit)]
final readonly class ResetSettingCommand extends SettingCommand
{
    public function __construct(
        public SettingReference $setting,
        public int $expectedRevision,
    ) {}
}
