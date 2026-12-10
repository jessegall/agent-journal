<?php

declare(strict_types=1);

namespace App\Deprecated\Settings;

use App\Deprecated\Settings\Contracts\SettingsDefinition;
use App\Deprecated\Settings\Declarations\SettingGroup;
use App\Deprecated\Settings\Declarations\StringSetting;
use App\Deprecated\Settings\Declarations\ToggleGroup;
use App\Deprecated\Settings\ResourceLimitCatalogue;

/**
 * The settings Core itself declares.
 *
 * @deprecated
 */
final class CoreSettingCatalogue implements SettingsDefinition
{
    /**
     * The key of the journal's name, which the installer seeds.
     */
    public const string DISPLAY_NAME = 'display_name';

    public readonly StringSetting $displayName;

    public readonly SettingGroup $general;

    public readonly ResourceLimitCatalogue $resources;

    /**
     * @param  list<ToggleGroup>  $domainSwitches  the groups that switch each domain, listed after Core's own
     * @param  string  $journalName  the name the installer chose, shown until the owner saves another
     */
    public function __construct(private readonly array $domainSwitches = [], string $journalName = 'Journal')
    {
        $this->resources = new ResourceLimitCatalogue();

        $this->displayName = StringSetting::make(
            key: self::DISPLAY_NAME,
            label: 'Journal name',
            default: $journalName,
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
            $this->resources->group,
            ...$this->domainSwitches,
        ];
    }
}
