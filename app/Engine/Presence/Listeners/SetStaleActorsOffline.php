<?php

declare(strict_types=1);

namespace App\Engine\Presence\Listeners;

use App\Engine\Bus\CommandBus;
use App\Engine\Presence\Commands\UpdateStaleActorPresences\UpdateStaleActorPresencesCommand;
use Illuminate\Container\Attributes\Config;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Queue\Events\Looping;

/**
 * Sets offline, once a minute from the job worker's loop, every actor that gave no sign for the configured minutes.
 */
final readonly class SetStaleActorsOffline
{
    /**
     * How often the stale actors are taken offline, in seconds.
     */
    private const int SWEEP_SECONDS_LIMIT = 60;

    public function __construct(
        private CommandBus $commands,
        private Repository $cache,
        #[Config('journal.presence.offline_after_minutes')]
        private int $offlineAfterMinutes,
    ) {}

    /**
     * Takes the stale actors offline unless a worker did within the last minute.
     */
    public function handle(Looping $event): void
    {
        $isFirstInMinute = $this->cache->add('actor-presence-sweep', true, self::SWEEP_SECONDS_LIMIT);

        if ($isFirstInMinute) {
            $this->commands->dispatch(new UpdateStaleActorPresencesCommand($this->offlineAfterMinutes));
        }
    }
}
