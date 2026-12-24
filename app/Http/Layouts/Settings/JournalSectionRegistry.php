<?php

declare(strict_types=1);

namespace App\Http\Layouts\Settings;

use App\Engine\Settings\AppEnvironment;
use App\Engine\Settings\Enums\SettingGroup;

/**
 * The journal's own sections of the settings, in the order they show, by the name of their page's route: the
 * Developer section only while the journal is developed.
 */
final readonly class JournalSectionRegistry
{
    public function __construct(private AppEnvironment $environment) {}

    /**
     * Every section the journal shows now.
     *
     * @return array<string, SettingGroup>
     */
    public function all(): array
    {
        if (! $this->environment->isDevelopment()) {
            return [
                'settings' => SettingGroup::System,
                'settings.resources' => SettingGroup::Resources,
            ];
        }

        return [
            'settings' => SettingGroup::System,
            'settings.resources' => SettingGroup::Resources,
            'settings.developer' => SettingGroup::Developer,
        ];
    }
}
