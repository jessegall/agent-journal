<?php

declare(strict_types=1);

namespace App\Settings\Commands\SetStringSetting;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Settings\Data\SettingsChange;
use App\Settings\Dtos\SettingReference;
use App\Settings\Policies\SettingPolicy;
use App\Settings\SettingCommand;

/**
 * Stores a text setting's value as the owner's next revision.
 *
 * @extends SettingCommand<SettingsChange>
 */
#[Authorize(SettingPolicy::class, AccessType::Edit)]
final readonly class SetStringSettingCommand extends SettingCommand
{
    public function __construct(
        public SettingReference $setting,
        public string $settingText,
        public int $expectedRevision,
    ) {}
}
