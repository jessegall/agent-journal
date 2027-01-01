<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Loans\Support;

use Acme\TestLibrary\Loans\Commands\GrantLoan\GrantLoanCommand;
use Acme\TestLibrary\Loans\Commands\PullBackLoan\PullBackLoanCommand;
use Acme\TestLibrary\Loans\Commands\ReleaseLoansOf\ReleaseLoansOfCommand;
use Acme\TestLibrary\Loans\Commands\ReleaseLoanStart\ReleaseLoanStartCommand;
use Acme\TestLibrary\Loans\Commands\SettleLoan\SettleLoanCommand;
use Acme\TestLibrary\Loans\Dto\LoanGoal;
use Acme\TestLibrary\Loans\Models\Loan;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\QueryLimit;
use App\Engine\Goals\GoalCondition;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Engine\Settings\Contracts\Settings;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Contracts\DeletedAgentExtension;
use Domain\Core\Agents\Contracts\GoalSource;
use Domain\Core\Agents\Contracts\NobodyCanTakeSource;
use Domain\Core\Agents\Contracts\PositionedGoalSource;
use Domain\Core\Agents\Contracts\SettledGoalSource;
use Domain\Core\Agents\Contracts\TakenOverGoalSource;
use Domain\Core\Agents\Dto\GoalItem;
use Domain\Core\Agents\Dto\GoalOffer;
use Domain\Core\Agents\Dto\GoalStanding;
use Domain\Core\Agents\Dto\OpenWork;
use Domain\Projects\Contracts\WorkingProjectReader;
use Override;

/**
 * Loans as the goals of agents: the ones an agent has to see returned, and the one it can be given.
 */
final readonly class LoanGoalSource implements
    DeletedAgentExtension,
    GoalSource,
    NobodyCanTakeSource,
    PositionedGoalSource,
    SettledGoalSource,
    TakenOverGoalSource
{
    /**
     * The setting that leaves it to each agent to take a loan by itself.
     */
    public const string AGENTS_CHOOSE = 'test_library.agents_choose_loans';

    public function __construct(
        private Settings $settings,
        private WorkingProjectReader $projects,
        private CommandBus $commands,
        private AgentsApi $agents,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function commandsFor(string $actorId, array $childActorIds, Option $parentActorId = new None()): array
    {
        return [new ReleaseLoansOfCommand($actorId)];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function items(array $actorIds): array
    {
        $held = Loan::query()->heldByAnyOf($actorIds)->unreturned()->mostPressingFirst()
            ->limit(QueryLimit::RECORD_LIMIT)
            ->get();

        return $held->map(static fn (Loan $loan): GoalItem => LoanGoal::of($loan)->item)->values()->all();
    }

    /**
     * {@inheritDoc}
     *
     * One aggregate query counts for every target at once, however many loans come first. Every actor reads every loan.
     */
    #[Override]
    public function standingsOf(Actor $viewer, array $targets, array $covered): array
    {
        $tally = LoanTally::of(self::holderIdsOf($targets), $targets, $covered);
        $standings = [];

        foreach ($targets as $number => $target) {
            $standings[$target->record->toText()] = new GoalStanding(
                $tally->isHeld($number),
                $tally->aheadOf($number),
                $tally->currentOf($target->actorId),
            );
        }

        return $standings;
    }

    /**
     * {@inheritDoc}
     *
     * Every loan of this library stands outside all projects, so none is free for an agent that works in one.
     */
    #[Override]
    public function bestFor(string $actorId): Option
    {
        if ($this->settings->isOn(self::AGENTS_CHOOSE) || $this->projects->projectOf($actorId)->isDefined()) {
            return new None();
        }

        $free = Loan::query()->free()->wanted()->unreturned()->notLeftBy($actorId)->mostPressingFirst()
            ->limit(QueryLimit::RECORD_LIMIT)
            ->get()
            ->first(GoalCondition::isMet(...));

        return Option::fromValue($free)->map(self::offerOf(?, $actorId));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function grant(GoalOffer $offer): bool
    {
        if ($this->settings->isOn(self::AGENTS_CHOOSE)) {
            return false;
        }

        $command = new GrantLoanCommand($offer->record->id, $offer->actorId, $offer->holderRevision);

        return $this->commands->dispatch($command);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function activeAmong(array $actorIds): array
    {
        $active = [];

        foreach (array_chunk($actorIds, QueryLimit::RECORD_LIMIT) as $chunk) {
            foreach (GoalItem::needed($this->items($chunk)) as $item) {
                if ($item->isActive) {
                    $active[] = $item->actorId;
                }
            }
        }

        return array_values(array_unique($active));
    }

    /**
     * {@inheritDoc}
     *
     * Any agent that takes new work and is in no project qualifies, online or not.
     */
    #[Override]
    public function noteNobodyCanTake(RecordReference $record): bool
    {
        if (! $record->isOf(Loan::class)) {
            return false;
        }

        return $this->noteUnlessQualified($record->id);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function settle(string $actorId): bool
    {
        $held = Loan::query()->heldByAnyOf([$actorId])->unreturned()->mostPressingFirst()
            ->limit(QueryLimit::RECORD_LIMIT)
            ->get()
            ->filter(static fn (Loan $loan): bool => GoalCondition::isMet($loan) && $loan->pause_reason->isEmpty());

        foreach ($held as $loan) {
            $this->commands->dispatch(new SettleLoanCommand($loan->id, $actorId, $loan->holder_revision));
        }

        return $held->isNotEmpty();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function takeBackUnbegun(RecordReference $record, string $actorId, int $holderRevision): void
    {
        if ($record->isOf(Loan::class)) {
            $this->commands->dispatch(new PullBackLoanCommand($record->id, $actorId, $holderRevision));
        }
    }

    /**
     * {@inheritDoc}
     *
     * A start that failed for good frees the loan for another.
     */
    #[Override]
    public function takeOver(OpenWork $work): bool
    {
        if (! $work->record->isOf(Loan::class)) {
            return false;
        }

        return $this->commands->dispatch(new ReleaseLoanStartCommand($work->record->id, $work->actorId));
    }

    /**
     * The agents that have the goals, each once.
     *
     * @param  list<GoalItem>  $goals
     * @return list<string>
     */
    private static function holderIdsOf(array $goals): array
    {
        return collect($goals)->map(static fn (GoalItem $goal): string => $goal->actorId)->unique()->values()->all();
    }

    /**
     * Notes on the free loan that nobody can take it, unless some agent qualifies; says whether it did.
     */
    private function noteUnlessQualified(string $loanId): bool
    {
        $free = Loan::query()->free()->wanted()->unreturned()->whereKey($loanId)->unnoted();

        foreach ($free->option()->filter(GoalCondition::isMet(...)) as $loan) {
            if ($this->hasQualifiedAgent()) {
                return false;
            }

            $loan->noteNobodyCanTake();

            return true;
        }

        return false;
    }

    /**
     * Whether some agent takes new work and is in no project.
     */
    public function hasQualifiedAgent(): bool
    {
        $filters = AgentFilters::all()->listed()->undismissed()->takingNewTasks()->limit(QueryLimit::RECORD_LIMIT);

        $actorIds = $this->agents->findMany($filters)
            ->map(static fn (AgentContract $agent): string => $agent->actorId)
            ->values()
            ->all();

        return count($this->projects->projectsOf($actorIds)) < count($actorIds);
    }

    /**
     * The free loan as offered to the agent.
     */
    private static function offerOf(Loan $loan, string $actorId): GoalOffer
    {
        return new GoalOffer(
            source: self::class,
            record: RecordReference::to(Loan::class, $loan->id),
            actorId: $actorId,
            giverActorId: $loan->requester_actor_id->getOrElse($loan->actor_id),
            holderRevision: $loan->holder_revision,
            priority: $loan->priority(),
            isAssigned: false,
            isOrdered: false,
        );
    }
}
