<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Domains\PageMemory;
use App\Engine\Options\Option;
use Domain\Core\Agents\Contracts\AgentRunner;
use Illuminate\Container\Attributes\Scoped;

/**
 * Finds the place an agent runs other than the journal's containers; none for an agent the containers run.
 */
#[Scoped]
final readonly class AgentRunnerResolver
{
    public function __construct(private Journal $journal, private PageMemory $page) {}

    /**
     * The place that claims the agent; none when the journal's containers run it.
     *
     * @param  string  $actorId
     * @return Option<AgentRunner>
     */
    public function claimingRunnerOf(string $actorId): Option
    {
        return $this->page->remember(self::class.$actorId, fn (): Option => $this->findClaimingRunnerOf($actorId));
    }

    /**
     * The first runner that claims the agent.
     *
     * @param  string  $actorId
     * @return Option<AgentRunner>
     */
    private function findClaimingRunnerOf(string $actorId): Option
    {
        $runners = $this->journal->extensions()->implementing(AgentRunner::class)->make();
        $claiming = array_find($runners, static fn (AgentRunner $runner): bool => $runner->claims($actorId));

        return Option::fromValue($claiming);
    }

    /**
     * The agents of the list that a place claims, read for all of them at once.
     *
     * @param  list<string>  $actorIds
     * @return list<string>
     */
    public function claimedAmong(array $actorIds): array
    {
        $claimed = $this->page->rememberEach(self::class.' claimed', $actorIds, $this->findClaimedAmong(...));

        return array_keys($claimed);
    }

    /**
     * The claimed agents, keyed by their actor ids.
     *
     * @param  list<string>  $actorIds
     * @return array<string, true>
     */
    private function findClaimedAmong(array $actorIds): array
    {
        $runners = $this->journal->extensions()->implementing(AgentRunner::class)->make();
        $claimed = array_map(static fn (AgentRunner $runner): array => $runner->claimedAmong($actorIds), $runners);

        return array_fill_keys(array_merge(...$claimed), true);
    }

    /**
     * The place that claims each agent of the list that one claims, read for all of them at once.
     *
     * @param  list<string>  $actorIds
     * @return array<string, AgentRunner>
     */
    public function claimingRunnersOf(array $actorIds): array
    {
        $claiming = [];

        foreach ($this->journal->extensions()->implementing(AgentRunner::class)->make() as $runner) {
            $claiming += array_fill_keys($runner->claimedAmong($actorIds), $runner);
        }

        return $claiming;
    }

    /**
     * The agents of the list that are about to be started, read for all of them at once.
     *
     * @param  list<string>  $actorIds
     * @return list<string>
     */
    public function aboutToStartAmong(array $actorIds): array
    {
        $runners = $this->journal->extensions()->implementing(AgentRunner::class)->make();
        $starting = array_map(static fn (AgentRunner $runner): array => $runner->aboutToStartAmong($actorIds), $runners);

        return array_values(array_unique(array_merge(...$starting)));
    }
}
