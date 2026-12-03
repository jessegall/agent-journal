<?php

declare(strict_types=1);

namespace App\Skills;

use App\Bus\Results\ResultFrames;
use App\Skills\Contracts\Work\StackTransactionRunner;
use App\Skills\Events\SkillReadAsked;
use App\States\Contracts\Work\AgentStacks;
use App\States\Data\StackTarget;
use App\States\ReadSkillState;
use App\States\StartPayloads\SessionStart;
use App\States\StateBuilder;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;

/**
 * The one place that asks an agent to read skills whole: it puts the reading state on the agent's stack, which stays
 * as it is while one is active, and says which skills it takes on. An empty list asks nothing.
 */
final readonly class SkillReadRequester
{
    public function __construct(
        private AgentStacks $stacks,
        private ResultFrames $replies,
        private StackTransactionRunner $transactions,
        private StateBuilder $states,
    ) {}

    /**
     * @param  list<string>  $keys
     */
    public function ask(StackTarget $target, array $keys): void
    {
        if ($keys === []) {
            return;
        }

        $this->transactions->run(function () use ($target, $keys): void {
            $this->stacks->push($target, $this->states->makeAs(ReadSkillState::class, new SessionStart($target)));

            $askId = strtolower((string) Str::ulid());

            $this->replies->afterCommit(new SkillReadAsked(
                $target->sessionId,
                $keys,
                $askId,
                (int) CarbonImmutable::now()->format('Uu'),
            ));
        });
    }
}
