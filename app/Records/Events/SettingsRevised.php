<?php

declare(strict_types=1);

namespace App\Records\Events;

/**
 * An owner's settings document was revised.
 *
 * @deprecated
 */
final readonly class SettingsRevised implements RecordEvent
{
    public function __construct(
        public string $settingsId,
    ) {}
}
