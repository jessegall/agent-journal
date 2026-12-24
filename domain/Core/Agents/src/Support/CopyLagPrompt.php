<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Drivers\Data\CopyLagData;
use App\Engine\Options\Option;
use Domain\Core\Agents\Contracts\CopyLagRule;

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
     * Whether the agent and its parent hear that the agent's copy is behind.
     */
    public function isWantedBy(string $actorId): bool
    {
        $rules = $this->journal->extensions()->implementing(CopyLagRule::class)->make();

        return ! array_any($rules, static fn (CopyLagRule $rule): bool => $rule->isBehindOnPurpose($actorId));
    }

    /**
     * What the parent of the agent reads when both sides changed files.
     */
    public static function forParent(string $name, CopyLagData $lag): string
    {
        return trans_choice('agents.prompts.subagent_copy_behind', $lag->commits, [
            'name' => $name,
            'base' => $lag->base,
            'files' => implode(', ', $lag->files),
        ]);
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
