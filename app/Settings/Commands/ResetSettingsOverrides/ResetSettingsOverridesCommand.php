<?php

declare(strict_types=1);

namespace App\Settings\Commands\ResetSettingsOverrides;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Settings\Policies\SettingPolicy;
use App\Settings\SettingCommand;

/**
 * The owner takes every changed setting of one group back to its default, against the revision the page read, keeping
 * the group's own switch; returns the revision the last reset made, or the one given when nothing was changed.
 *
 * @extends SettingCommand<int>
 */
#[Authorize(SettingPolicy::class, AccessType::Update)]
final readonly class ResetSettingsOverridesCommand extends SettingCommand
{
    public function __construct(
        public string $owner,
        public string $group,
        public int $expectedRevision,
    ) {}
}
