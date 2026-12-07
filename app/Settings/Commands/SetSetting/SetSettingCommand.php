<?php

declare(strict_types=1);

namespace App\Settings\Commands\SetSetting;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Settings\Contracts\SettingValue;
use App\Settings\Data\SettingsChange;
use App\Settings\Dtos\SettingReference;
use App\Settings\Policies\SettingPolicy;
use App\Settings\SettingCommand;

/**
 * Stores a setting's value, or its chosen option, as the owner's next revision, or lets it follow its default again.
 *
 * @extends SettingCommand<SettingsChange>
 */
#[HandledBy(SetSettingHandler::class)]
#[Authorize(SettingPolicy::class, AccessType::Edit)]
final readonly class SetSettingCommand extends SettingCommand
{
    public function __construct(
        public SettingReference $setting,
        public SettingValue $value,
        public int $expectedRevision,
    ) {}
}
