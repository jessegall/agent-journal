<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Attributes\RunEvery;
use App\Engine\Settings\Contracts\Settings;
use Domain\Core\Agents\Commands\HoldAgentNotice\HoldAgentNoticeCommand;
use Domain\Core\Agents\Data\HoldAgentNoticeData;
use Domain\Core\Agents\Dto\SubagentProgress;
use Domain\Core\Agents\Enums\SubagentStatus;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Models\AgentAssignment;
use Domain\Core\Agents\Support\SubagentProgressReader;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Builder;

/**
 * Notifies a parent when its subagent has gone silent on its work, or stopped without its report, so nobody waits for a
 * report that cannot come; once for each silence.
 */
#[RunEvery(1)]
final class NoticeSilentSubagents implements BusMessage, ShouldQueue
{
    /**
     * The silent after minutes.
     */
    public const string SILENT_AFTER_MINUTES = 'agents.silent_after_minutes';

    /**
     * How long a notice given is remembered, so the parent gets one notice of one silence.
     */
    private const int REMEMBERED_DAYS = 7;

    /**
     * Holds a notice, once, for the parent of each subagent that owes its report and gives no sign of working.
     */
    public function handle(
        SubagentProgressReader $progress,
        CommandBus $commands,
        Settings $settings,
        Repository $cache,
    ): void {
        $assignments = AgentAssignment::query()
            ->whereHas('child', static fn (Builder $child): Builder => $child->where('is_dismissed', false))
            ->with('child')
            ->get()
            ->keyBy('child_id');

        $children = $assignments->map(static fn (AgentAssignment $assignment): Agent => $assignment->child)->values();
        $minutes = $settings->numberOf(self::SILENT_AFTER_MINUTES);

        foreach ($progress->progressOf($children) as $childId => $state) {
            $assignment = $assignments[$childId];

            foreach (self::noticeOf($assignment, $state, $minutes) as $text) {
                $source = "subagent-silence:{$childId}:{$state->changedAt->getTimestamp()}";

                if (! $cache->add("notices.{$source}", true, now()->addDays(self::REMEMBERED_DAYS))) {
                    continue;
                }

                $commands->dispatch(new HoldAgentNoticeCommand(
                    $assignment->parent_actor_id,
                    HoldAgentNoticeData::new($source, $text, $assignment->inbox_id),
                ));
            }
        }
    }

    /**
     * The notice the parent gets about the subagent; none while it works, waits for something or reported.
     *
     * @param  AgentAssignment  $assignment
     * @param  SubagentProgress  $state
     * @param  int  $minutes
     * @return list<string>
     */
    private static function noticeOf(AgentAssignment $assignment, SubagentProgress $state, int $minutes): array
    {
        $words = [
            'name' => $assignment->child->name,
            'inbox' => $assignment->inbox_id,
        ];

        $isSilent = $state->changedAt->lessThan(now()->subMinutes($minutes));

        return match ($state->status) {
            SubagentStatus::Running, SubagentStatus::Starting => $isSilent
                ? [__('agents.prompts.subagent_silent', [
                    ...$words,
                    'minutes' => $minutes,
                ])]
                : [],
            SubagentStatus::Stopped, SubagentStatus::Interrupted => [
                __('agents.prompts.subagent_stopped_unreported', $words),
            ],
            default => [],
        };
    }
}
