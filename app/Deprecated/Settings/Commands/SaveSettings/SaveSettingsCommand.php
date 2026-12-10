<?php

declare(strict_types=1);

namespace App\Deprecated\Settings\Commands\SaveSettings;

use App\Deprecated\Settings\Dtos\SubmittedSetting;
use App\Deprecated\Settings\SettingCommand;

/**
 * The owner saves the settings page of one owner: every changed value, in the catalogue's order, against the revision
 * the page read; returns the revision the last change made, or the one given when nothing changed.
 *
 * @extends SettingCommand<int>
 *
 * @deprecated
 */
final readonly class SaveSettingsCommand extends SettingCommand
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
