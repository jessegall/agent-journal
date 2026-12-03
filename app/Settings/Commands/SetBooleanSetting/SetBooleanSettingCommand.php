<?php

declare(strict_types=1);

namespace App\Settings\Commands\SetBooleanSetting;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Settings\Data\SettingReference;
use App\Settings\Data\SettingsChange;
use App\Settings\Policies\SettingPolicy;
use App\Support\Command;

/**
 * Stores an on-or-off setting's value as the owner's next revision.
 *
 * @extends Command<SettingsChange>
 */
#[Authorize(SettingPolicy::class, AccessType::Edit)]
final readonly class SetBooleanSettingCommand extends Command
{
    public function __construct(
        public SettingReference $setting,
        public bool $isEnabled,
        public int $expectedRevision,
    ) {}
}
