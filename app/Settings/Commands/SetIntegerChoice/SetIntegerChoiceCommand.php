<?php

declare(strict_types=1);

namespace App\Settings\Commands\SetIntegerChoice;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Settings\Data\SettingsChange;
use App\Settings\Dtos\SettingReference;
use App\Settings\Policies\SettingPolicy;
use App\Settings\SettingCommand;

/**
 * Stores the chosen whole-number option of a choice or int-backed enum setting as the owner's next revision.
 *
 * @extends SettingCommand<SettingsChange>
 */
#[Authorize(SettingPolicy::class, AccessType::Edit)]
final readonly class SetIntegerChoiceCommand extends SettingCommand
{
    public function __construct(
        public SettingReference $setting,
        public int $selectedKey,
        public int $expectedRevision,
    ) {}
}
