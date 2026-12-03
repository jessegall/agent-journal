<?php

declare(strict_types=1);

namespace App\Records\Events;

use App\Bus\Results\DefersUntilCommit;

/**
 * An owner's settings document was revised.
 */
final readonly class SettingsRevised implements RecordEvent
{
    use DefersUntilCommit;

    public function __construct(
        public string $settingsId,
    ) {}
}
