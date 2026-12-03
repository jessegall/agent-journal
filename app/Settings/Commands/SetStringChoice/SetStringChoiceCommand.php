<?php

declare(strict_types=1);

namespace App\Settings\Commands\SetStringChoice;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Settings\Data\SettingReference;
use App\Settings\Data\SettingsChange;
use App\Settings\Policies\SettingPolicy;
use App\Support\Command;

/**
 * Stores the chosen text option of a choice or string-backed enum setting as the owner's next revision.
 *
 * @extends Command<SettingsChange>
 */
#[Authorize(SettingPolicy::class, AccessType::Edit)]
final readonly class SetStringChoiceCommand extends Command
{
    public function __construct(
        public SettingReference $setting,
        public string $selectedKey,
        public int $expectedRevision,
    ) {}
}
