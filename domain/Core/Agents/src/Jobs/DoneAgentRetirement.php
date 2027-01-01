<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Domains\Attributes\RunEvery;
use App\Engine\Settings\Contracts\Settings;
use Carbon\CarbonImmutable;
use Domain\Core\Agents\CleanUp\AgentRetirer;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Attributes\Connection;
use Illuminate\Queue\Attributes\Queue;

/**
 * Cleans up after child agents nobody needs any more, once their work is merged.
 */
#[RunEvery(5)]
#[Queue('long'), Connection('long')]
final class DoneAgentRetirement implements BusMessage, ShouldQueue
{
    /**
     * The minutes a child agent has to be quiet since its report; with 0 none is cleaned up by itself.
     */
    public const string QUIET_MINUTES = 'agents.retire_after_minutes';

    /**
     * How many child agents one round takes, as each can cost a look in its copy of the project.
     */
    private const int LIMIT = 10;

    /**
     * Retires some of them that are quiet for the time of the setting.
     */
    public function handle(AgentRetirer $children, Settings $settings): void
    {
        $minutes = $settings->numberOf(self::QUIET_MINUTES);

        if ($minutes > 0) {
            $quietSince = CarbonImmutable::now()->subMinutes($minutes);

            $children->review($quietSince, self::LIMIT);
        }
    }
}
