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
    /**
     * How many of the files both sides changed a notice names before it says how many more there are.
     */
    private const int SHOWN_FILES_LIMIT = 5;

    /**
     * How many other copies a notice looks at, the newest first.
     */
    private const int NAMED_COPIES_LIMIT = 20;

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
     * The notice for the parent of the agent when both sides changed files: one for the parent, naming every subagent
     * whose copy misses commits and shares a changed file with its branch. None for an agent without a parent, or whose
     * copy is behind on purpose.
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

        return Agent::query()->parentOf($agent->actorId)->get()
            ->map(
                fn (Agent $parent): HoldAgentNoticeCommand => new HoldAgentNoticeCommand(
                    $parent->actor_id,
                    $this->parentNoticeOf($parent, $agent, $lag),
                ),
            )
            ->values()
            ->all();
    }

    /**
     * The notice the parent holds for its subagents: the copy of the agent asking takes the lag given here, and every
     * other subagent of the parent the lag it last reported.
     */
    private function parentNoticeOf(Agent $parent, AgentContract $agent, CopyLagData $lag): HoldAgentNoticeData
    {
        $names = [$agent->name];
        $files = $lag->files;

        $children = Agent::query()
            ->startedBy($parent->id)
            ->undismissed()
            ->withCopyLag()
            ->latest('id')
            ->limit(self::NAMED_COPIES_LIMIT)
            ->get();

        foreach ($children as $child) {
            if ($child->actor_id === $agent->actorId) {
                continue;
            }

            $shared = $child->copy_lag->filter(
                static fn (CopyLagData $other): bool => $other->isBehindWithSharedFiles(),
            );

            foreach ($shared as $childLag) {
                $names[] = $child->name;
                $files = [...$files, ...$childLag->files];
            }
        }

        $text = self::copiesWordsOf($names, $lag, array_values(array_unique($files)));

        return HoldAgentNoticeData::new("copy-lag:{$parent->id}:{$lag->commit}", $text);
    }

    /**
     * The words of the parent's notice about the copies of its subagents, with the first files they share.
     *
     * @param  list<string>  $names
     * @param  CopyLagData  $lag
     * @param  list<string>  $files
     * @return string
     */
    private static function copiesWordsOf(array $names, CopyLagData $lag, array $files): string
    {
        $key = count($names) > 1
            ? 'agents.prompts.started_agents_copy_behind'
            : 'agents.prompts.started_agent_copy_behind';

        return trans_choice($key, $lag->commits, [
            'names' => implode(', ', $names),
            'base' => $lag->base,
            'files' => self::listedFilesOf($files),
        ]);
    }

    /**
     * The first files of the list, and how many more there are after them.
     *
     * @param  list<string>  $files
     * @return string
     */
    private static function listedFilesOf(array $files): string
    {
        $shown = array_slice($files, 0, self::SHOWN_FILES_LIMIT);
        $more = count($files) - count($shown);
        $listed = implode(', ', $shown);

        if ($more === 0) {
            return $listed;
        }

        return implode(' ', [$listed, __('agents.prompts.files_more', ['count' => $more])]);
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
