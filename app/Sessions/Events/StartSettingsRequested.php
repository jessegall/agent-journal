<?php

declare(strict_types=1);

namespace App\Sessions\Events;

use App\Bus\Contracts\Events\RepliedAtOnce;
use App\Bus\Results\DefersUntilCommit;
use App\Drivers\DriverKey;
use App\Sessions\IsolatedHookSettingFile;

/**
 * A driver is about to be started: listeners add the hooks and tool rules its isolated settings need.
 */
final readonly class StartSettingsRequested implements RepliedAtOnce, SessionEvent
{
    use DefersUntilCommit;

    public function __construct(
        public DriverKey $driver,
        public IsolatedHookSettingFile $settings,
    ) {}
}
