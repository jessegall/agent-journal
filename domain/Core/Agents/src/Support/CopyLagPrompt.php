<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Drivers\Data\CopyLagData;
use App\Engine\Options\Option;
use Domain\Core\Agents\Commands\HoldAgentNotice\HoldAgentNoticeCommand;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\CopyLagRule;
use Domain\Core\Agents\Data\HoldAgentNoticeData;
use Domain\Core\Agents\Models\Agent;

/**
 * The words for an agent, and for its parent, when the agent's own copy of the project misses commits of the branch it was
 * made from.
 */
final readonly class CopyLagPrompt
{
    public function __construct(private Journal $journal) {}

    /**
     * How many commits the agent's copy misses, and which files both sides changed; none when it misses none, or misses
     * them on purpose.
     *
     * @param  string  $actorId
     * @param  CopyLagData  $lag
     * @return Option<string>
     */
    public function forAgent(string $actorId, CopyLagData $lag): Option
    {
        return Option::when($lag->isBehind() && $this->isWantedBy($actorId), static fn (): string => self::wordsOf($lag));
    }

    /**
     * Whether the agent and its parent get a notice when the agent's copy is behind.
     */
    public function isWantedBy(string $actorId): bool
    {
        $rules = $this->journal->extensions()->implementing(CopyLagRule::class)->make();

        return ! array_any($rules, static fn (CopyLagRule $rule): bool => $rule->isBehindOnPurpose($actorId));
    }

    /**
     * The notice for the parent of the agent when both sides changed files; none for an agent without a parent, or whose copy
     * is behind on purpose.
     *
     * @param  AgentContract  $agent
     * @param  CopyLagData  $lag
     * @return list<HoldAgentNoticeCommand>
     */
    public function noticesForParent(AgentContract $agent, CopyLagData $lag): array
    {
        if (! $this->isWantedBy($agent->actorId)) {
            return [];
        }

        $text = trans_choice('agents.prompts.started_agent_copy_behind', $lag->commits, [
            'name' => $agent->name,
            'base' => $lag->base,
            'files' => implode(', ', $lag->files),
        ]);

        $data = HoldAgentNoticeData::new("copy-lag:{$agent->id}:{$lag->commit}", $text);

        return Agent::query()->parentOf($agent->actorId)->get()
            ->map(
                static fn (Agent $parent): HoldAgentNoticeCommand => new HoldAgentNoticeCommand(
                    $parent->actor_id,
                    $data,
                ),
            )
            ->values()
            ->all();
    }

    /**
     * The words for the lag.
     */
    private static function wordsOf(CopyLagData $lag): string
    {
        $words = [
            'base' => $lag->base,
            'files' => implode(', ', $lag->files),
        ];

        $missed = trans_choice('agents.prompts.copy_behind', $lag->commits, $words);
        $advice = $lag->files === [] ? 'copy_behind_none' : 'copy_behind_files';

        return $missed.' '.__("agents.prompts.{$advice}", $words);
    }
}
