<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use Domain\Core\Agents\CleanUp\AgentRetirer;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Attributes\Connection;
use Illuminate\Queue\Attributes\Queue;

/**
 * Cleans up after all child agents nobody needs any more at once, for the user who chose that.
 */
#[Queue('long'), Connection('long')]
final class FreeAgentRetirement implements BusMessage, ShouldBeUnique, ShouldQueue
{
    /**
     * How many child agents one press takes at most.
     */
    private const int LIMIT = 200;

    public int $tries = 1;

    /**
     * How long, in seconds, the job of a killed worker holds back the next one.
     */
    public int $uniqueFor = 900;

    /**
     * Retires each of them, however short ago it reported.
     */
    public function handle(AgentRetirer $children): void
    {
        $children->retireQuietSince(now(), self::LIMIT);
    }
}
