<?php

declare(strict_types=1);

namespace App\Settings\Events;

/**
 * An owner's settings document was revised.
 */
final readonly class SettingsRevised implements SettingEvent
{
    public function __construct(
        public string $settingsId,
    ) {}
}
