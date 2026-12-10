<?php

declare(strict_types=1);

namespace App\Deprecated\Records\Events;

use App\Deprecated\Records\Events\RecordEvent;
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
