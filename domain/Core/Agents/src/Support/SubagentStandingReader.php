<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Core\Agents\Dto\SubagentStanding;
use Domain\Core\Agents\Models\Agent;

/**
 * Reads how every subagent of a list stands without reading how far each one is: that takes a few queries for one, so it
 * is done only for those whose work may go on.
 */
final readonly class SubagentStandingReader
{
    public function __construct(private SubagentProgressReader $progress) {}

    /**
     * How the subagents started in the subject and those they started themselves stand, the newest first; one that was
     * dismissed or given no work is left out.
     *
     * @param  string  $subject
     * @return list<SubagentStanding>
     */
    public function standingsUnder(string $subject): array
    {
        $progress = $this->progress->possiblyAtWorkUnder($subject);
        $standings = [];

        foreach (Agent::query()->underSubject($subject)
            ->undismissed()
            ->newestNumberFirst()
            ->forStandings()
            ->get() as $agent) {
            $known = Option::fromArraysValue($progress, $agent->id);

            foreach ($known->map(SubagentStanding::ofProgress($agent,
                ?))->orElse(self::ofSettled($agent)) as $standing) {
                $standings[] = $standing;
            }
        }

        return $standings;
    }

    /**
     * How a subagent stands whose work is over for sure: a native child as its host left it, and a journal subagent with
     * its report written. None for an agent that was given no work.
     *
     * @param  Agent  $agent
     * @return Option<SubagentStanding>
     */
    private static function ofSettled(Agent $agent): Option
    {
        foreach (Option::fromValue($agent->nativeOccurrence) as $occurrence) {
            return new Some(SubagentStanding::ofNative($agent, $occurrence));
        }

        return Option::when($agent->hasAssignment(), SubagentStanding::ofReported($agent));
    }
}
