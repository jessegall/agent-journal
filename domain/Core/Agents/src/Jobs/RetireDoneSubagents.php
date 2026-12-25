<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Attributes\RunEvery;
use App\Engine\Settings\Contracts\Settings;
use Domain\Core\Agents\CleanUp\DoneSubagentReader;
use Domain\Core\Agents\CleanUp\SubagentCleaner;
use Domain\Core\Agents\Commands\RetireSubagent\RetireSubagentCommand;
use Domain\Core\Agents\Models\Agent;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Cleans up after subagents nobody needs any more, once their work is merged.
 */
#[RunEvery(5)]
final class RetireDoneSubagents implements BusMessage, ShouldQueue
{
    /**
     * The minutes a subagent has to be quiet since its report; with 0 none is cleaned up by itself.
     */
    public const string QUIET_MINUTES = 'agents.retire_after_minutes';

    /**
     * Retires each of them that nothing keeps. One that fails holds up none of the others.
     */
    public function handle(
        DoneSubagentReader $subagents,
        SubagentCleaner $cleaner,
        CommandBus $commands,
        Settings $settings,
    ): void {
        $minutes = $settings->numberOf(self::QUIET_MINUTES);

        if ($minutes === 0) {
            return;
        }

        foreach ($subagents->quietSince(now()->subMinutes($minutes)) as $subagent) {
            rescue(static fn () => self::retire($subagent, $cleaner, $commands));
        }
    }

    /**
     * Retires the subagent unless something keeps it.
     */
    private static function retire(Agent $subagent, SubagentCleaner $cleaner, CommandBus $commands): void
    {
        if ($cleaner->answerFor($subagent)->isYes()) {
            $commands->dispatch(new RetireSubagentCommand($subagent->id));
        }
    }
}
