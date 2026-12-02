<?php

declare(strict_types=1);

namespace App\Settings\Commands\SetStringSetting;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Settings\Data\SettingReference;
use App\Settings\Data\SettingsChange;
use App\Settings\Policies\SettingPolicy;
use App\Support\Command;

/**
 * Stores a text setting's value as the owner's next revision.
 *
 * @extends Command<SettingsChange>
 */
#[Authorize(SettingPolicy::class, AccessType::Edit)]
final readonly class SetStringSettingCommand extends Command
{
    public function __construct(
        public SettingReference $setting,
        public string $settingText,
        public int $expectedRevision,
    ) {}
}
