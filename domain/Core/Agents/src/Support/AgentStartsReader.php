<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\PageMemory;
use App\Engine\Drivers\Enums\StartStep;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Core\Agents\Data\StartProgressData;
use Domain\Core\Agents\Enums\AgentStartStatus;
use Domain\Core\Agents\Models\AgentStart;
use Domain\Core\Agents\Resources\AgentStartResource;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * Reads the current start of an agent in an inbox.
 */
#[Scoped]
final readonly class AgentStartsReader
{
    public function __construct(private PageMemory $page) {}

    /**
     * The start of the agent for the inbox that runs now and does not read its message yet.
     *
     * @param  string  $actorId
     * @param  string  $inboxId
     * @return Option<AgentStartResource>
     */
    public function runningStartOf(string $actorId, string $inboxId): Option
    {
        $starting = $this->currentStartsIn($inboxId)->first(
            static fn (AgentStartResource $start): bool => $start->actorId === $actorId
                && $start->status->is(AgentStartStatus::Running)
                && ! $start->isReadingPrompt(),
        );

        return Option::fromValue($starting);
    }

    /**
     * The starts for the inbox that run or failed.
     *
     * @param  string  $inboxId
     * @return Collection<int, AgentStartResource>
     */
    private function currentStartsIn(string $inboxId): Collection
    {
        $starts = AgentStart::query()
            ->inInbox($inboxId)
            ->whereIn('status', [AgentStartStatus::Running, AgentStartStatus::Failed]);

        return $this->page->remember(self::class.$inboxId, self::resourcesOf($starts, ...));
    }

    /**
     * The actors of the agents that start for the inbox now and do not read its message yet, found in one query.
     *
     * @param  ModelQuery<covariant Model>  $agents
     * @param  string  $inboxId
     * @return list<string>
     */
    public function startingAmong(ModelQuery $agents, string $inboxId): array
    {
        return self::startingIn(AgentStart::query()->forAgents($agents), $inboxId)
            ->map(static fn (AgentStartResource $start): string => $start->actorId)
            ->values()
            ->all();
    }

    /**
     * Those of the starts that run for the inbox now and do not read its message yet.
     *
     * @param  ModelQuery<AgentStart>  $starts
     * @param  string  $inboxId
     * @return Collection<int, AgentStartResource>
     */
    private static function startingIn(ModelQuery $starts, string $inboxId): Collection
    {
        return $starts->inInbox($inboxId)
            ->withStatus(AgentStartStatus::Running)
            ->get()
            ->toBase()
            ->map(static fn (AgentStart $start): AgentStartResource => $start->asResource())
            ->reject(static fn (AgentStartResource $start): bool => $start->isReadingPrompt())
            ->values();
    }

    /**
     * Whether the agent could not start for the inbox and was not tried again since.
     */
    public function hasFailed(string $actorId, string $inboxId): bool
    {
        return $this->currentStartsIn($inboxId)->contains(
            static fn (AgentStartResource $start): bool => $start->actorId === $actorId
                && $start->status->is(AgentStartStatus::Failed),
        );
    }

    /**
     * Which of the agents could not start for one of the inboxes and were not tried again since: the inboxes of each, by
     * its actor.
     *
     * @param  list<string>  $actorIds
     * @param  list<string>  $inboxIds
     * @return array<string, list<string>>
     */
    public function failedAmong(array $actorIds, array $inboxIds): array
    {
        if ($actorIds === []) {
            return [];
        }

        return AgentStart::query()
            ->whereIn('actor_id', $actorIds)
            ->whereIn('inbox_id', $inboxIds)
            ->withStatus(AgentStartStatus::Failed)
            ->get(['actor_id', 'inbox_id'])
            ->groupBy('actor_id')
            ->map(static fn (Collection $failed): array => $failed->pluck('inbox_id')->values()->all())
            ->all();
    }

    /**
     * What the start does now; none while it is at the program itself, which is what starting means.
     *
     * @param  AgentStartResource  $start
     * @return Option<string>
     */
    public static function lineOf(AgentStartResource $start): Option
    {
        if (StartProgressData::stepOf($start->status, $start->steps)->is(StartStep::StartDriver)) {
            return new None();
        }

        return new Some(StartProgressData::lineOf($start->status, $start->steps));
    }

    /**
     * The starts the query finds, as their resources.
     *
     * @param  Builder<AgentStart>  $starts
     * @return Collection<int, AgentStartResource>
     */
    private static function resourcesOf(Builder $starts): Collection
    {
        return $starts->get()->toBase()->map(static fn (AgentStart $start): AgentStartResource => $start->asResource());
    }
}
