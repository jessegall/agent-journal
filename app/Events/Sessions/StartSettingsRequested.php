<?php

declare(strict_types=1);

namespace App\Events\Sessions;

use App\Contracts\Events\AnsweredAtOnce;
use App\Sessions\IsolatedHookSettings;

/**
 * A driver is about to be started: listeners add the hooks and tool rules its isolated settings need.
 */
final readonly class StartSettingsRequested implements AnsweredAtOnce, SessionEvent
{
    public function __construct(
        public string $driver,
        public IsolatedHookSettings $settings,
    ) {}
}
