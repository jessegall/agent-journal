<?php

declare(strict_types=1);

namespace App\Settings\Commands\SetDecimalSetting;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Settings\Data\Decimal;
use App\Settings\Data\SettingReference;
use App\Settings\Data\SettingsChange;
use App\Settings\Policies\SettingPolicy;
use App\Support\Command;

/**
 * Stores an exact decimal setting's value as the owner's next revision.
 *
 * @extends Command<SettingsChange>
 */
#[Authorize(SettingPolicy::class, AccessType::Edit)]
final readonly class SetDecimalSettingCommand extends Command
{
    public function __construct(
        public SettingReference $setting,
        public Decimal $settingDecimal,
        public int $expectedRevision,
    ) {}
}
