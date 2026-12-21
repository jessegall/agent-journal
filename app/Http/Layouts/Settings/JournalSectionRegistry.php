<?php

declare(strict_types=1);

namespace App\Http\Layouts\Settings;

use App\Http\Support\OwnerCheck;
use App\Engine\Settings\AppEnvironment;
use App\Engine\Settings\Enums\SettingGroup;

/**
 * The journal's own sections of the settings, in the order they show, by the name of their page's route: the
 * Users
 * section only for an owner, the Developer section only while the journal is developed.
 */
final readonly class JournalSectionRegistry
{
    public function __construct(private AppEnvironment $environment, private OwnerCheck $owner) {}

    /**
     * Every section the journal shows now.
     *
     * @return array<string, SettingGroup>
     */
    public function all(): array
    {
        return array_filter([
            'settings' => SettingGroup::System,
            'settings.users' => SettingGroup::Users,
            'settings.developer' => SettingGroup::Developer,
        ], $this->isShown(...));
    }

    /**
     * Whether the section shows now, for this user.
     */
    private function isShown(SettingGroup $group): bool
    {
        return match ($group) {
            SettingGroup::Users => $this->owner->passes(),
            SettingGroup::Developer => $this->environment->isDevelopment(),
            default => true,
        };
    }
}
