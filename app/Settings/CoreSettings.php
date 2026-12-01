<?php

declare(strict_types=1);

namespace App\Settings;

use App\Settings\Contracts\SettingsDefinition;
use App\Settings\Declarations\SettingGroup;
use App\Settings\Declarations\StringSetting;
use App\Settings\Declarations\ToggleGroup;

/**
 * The settings Core itself declares.
 */
final class CoreSettings implements SettingsDefinition
{
    public readonly StringSetting $displayName;

    public readonly SettingGroup $general;

    /**
     * @param  list<ToggleGroup>  $domainSwitches  the groups that switch each domain, listed after Core's own
     */
    public function __construct(private readonly array $domainSwitches = [])
    {
        $this->displayName = StringSetting::make(
            key: 'display_name',
            label: 'Journal name',
            default: 'Journal',
            minimumLength: 1,
            maximumLength: 200,
            description: 'Shown at the top of every page and in the browser tab.',
        );

        $this->general = SettingGroup::make(
            'general',
            'General',
            [$this->displayName],
            'What this journal is called.',
        );
    }

    public function groups(): array
    {
        return [
            $this->general,
            ...$this->domainSwitches,
        ];
    }
}
