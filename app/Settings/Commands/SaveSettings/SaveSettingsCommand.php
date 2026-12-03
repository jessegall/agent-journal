<?php

declare(strict_types=1);

namespace App\Settings\Commands\SaveSettings;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Command;
use App\Settings\Dtos\SubmittedSetting;
use App\Settings\Policies\SettingPolicy;

/**
 * The owner saves the settings page of one owner: every changed value, in the catalogue's order, against the revision
 * the page read; returns the revision the last change made, or the one given when nothing changed.
 *
 * @extends Command<int>
 */
#[Authorize(SettingPolicy::class, AccessType::Edit)]
final readonly class SaveSettingsCommand extends Command
{
    /**
     * @param  list<SubmittedSetting>  $settings
     */
    public function __construct(
        public string $owner,
        public array $settings,
        public int $expectedRevision,
    ) {}
}
