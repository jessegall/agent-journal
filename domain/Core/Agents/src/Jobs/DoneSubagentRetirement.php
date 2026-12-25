<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Domains\Attributes\RunEvery;
use App\Engine\Settings\Contracts\Settings;
use Domain\Core\Agents\CleanUp\SubagentRetirer;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Cleans up after subagents nobody needs any more, once their work is merged.
 */
#[RunEvery(5)]
final class DoneSubagentRetirement implements BusMessage, ShouldQueue
{
    /**
     * The minutes a subagent has to be quiet since its report; with 0 none is cleaned up by itself.
     */
    public const string QUIET_MINUTES = 'agents.retire_after_minutes';

    /**
     * How many subagents one round takes, as each can cost a look in its copy of the project.
     */
    private const int LIMIT = 10;

    /**
     * Retires some of them that are quiet for the time of the setting.
     */
    public function handle(SubagentRetirer $subagents, Settings $settings): void
    {
        $minutes = $settings->numberOf(self::QUIET_MINUTES);

        if ($minutes > 0) {
            $subagents->retireQuietSince(now()->subMinutes($minutes), self::LIMIT);
        }
    }
}
