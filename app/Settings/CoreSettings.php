<?php

declare(strict_types=1);

namespace App\Settings;

use App\Settings\Contracts\SettingsDefinition;
use App\Settings\Declarations\BooleanSetting;
use App\Settings\Declarations\SettingGroup;
use App\Settings\Declarations\StringSetting;
use App\Settings\Declarations\ToggleGroup;

/**
 * The settings Core itself declares.
 */
final class CoreSettings implements SettingsDefinition
{
    public readonly StringSetting $displayName;

    public readonly BooleanSetting $fixKnownProblems;

    public readonly SettingGroup $general;

    public readonly BooleanSetting $remoteProjects;

    public readonly SettingGroup $connectedProjects;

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

        $this->fixKnownProblems = BooleanSetting::make(
            key: 'fix_known_problems',
            label: 'Fix known problems myself',
            isDefault: true,
            description: 'The journal applies known fixes and lists what it did in Problems.',
        );

        $this->general = SettingGroup::make(
            'general',
            'General',
            [$this->displayName, $this->fixKnownProblems],
            'What this journal is called and how it fixes known problems.',
        );

        $this->remoteProjects = BooleanSetting::make(
            key: 'remote_projects',
            label: 'Connect projects on other machines',
            isDefault: false,
        );

        $this->connectedProjects = SettingGroup::make(
            'connected_projects',
            'Connected projects',
            [$this->remoteProjects],
            'Let projects on other computers connect to this journal.',
        );
    }

    public function groups(): array
    {
        return [
            $this->general,
            $this->connectedProjects,
            ...$this->domainSwitches,
        ];
    }
}
