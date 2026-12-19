<?php

declare(strict_types=1);

namespace App\Engine\Presence\Jobs;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Presence\Commands\UpdateStaleActorPresences\UpdateStaleActorPresencesCommand;
use App\Engine\Settings\Contracts\Settings;

/**
 * Takes offline, once a minute, every actor whose last sign is older than the setting's minutes.
 */
final readonly class SetStaleActorsOffline
{
    /**
     * The setting for how many minutes an actor stays online after its last sign.
     */
    public const string OFFLINE_AFTER_MINUTES = 'presence.offline_after_minutes';

    public function __construct(private CommandBus $commands, private Settings $settings) {}

    /**
     * Takes the stale actors offline.
     */
    public function __invoke(): void
    {
        $offlineAfterMinutes = $this->settings->numberOf(self::OFFLINE_AFTER_MINUTES);

        $this->commands->dispatch(new UpdateStaleActorPresencesCommand($offlineAfterMinutes));
    }
}
