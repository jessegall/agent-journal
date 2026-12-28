<?php

declare(strict_types=1);

namespace App\Mcp;

use App\Engine\Options\Option;
use App\Engine\Sessions\Contracts\CurrentRun;
use App\Engine\Sessions\Dto\RunOrigin;

/**
 * Notifies a running session once that the journal's tools changed since it read their list, such as after an update,
 * so it reads the list again and needs no restart.
 */
final readonly class ToolListNotice
{
    /**
     * The message that has a client read the list of tools again.
     */
    public const string METHOD = 'notifications/tools/list_changed';

    public function __construct(
        private CurrentRun $run,
        private ToolListHistory $history,
    ) {}

    /**
     * Remembers that the session of the request read the list of tools as it is now.
     */
    public function rememberRead(): void
    {
        foreach ($this->runId() as $runId) {
            $this->history->rememberReadBy($runId);
        }
    }

    /**
     * Whether the session of the request read another list than there is now, or was a minute ago, and was not notified
     * yet; it counts as notified from here on.
     */
    public function isDue(): bool
    {
        foreach ($this->runId() as $runId) {
            $readVersion = $this->history->versionReadBy($runId);

            if ($readVersion->filter($this->history->isCurrentFor($runId, ?))->isDefined()) {
                return false;
            }

            $this->history->rememberReadBy($runId);

            return $readVersion->isDefined();
        }

        return false;
    }

    /**
     * The run of the request; none for a request of no run.
     *
     * @return Option<string>
     */
    private function runId(): Option
    {
        return $this->run->origin()->map(static fn (RunOrigin $origin): string => $origin->runId);
    }
}
