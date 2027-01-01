<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Loans\Support;

use Acme\TestLibrary\Loans\Commands\GrantLoan\GrantLoanCommand;
use Acme\TestLibrary\Loans\Commands\ReleaseLoanStart\ReleaseLoanStartCommand;
use Acme\TestLibrary\Loans\Commands\SettleLoan\SettleLoanCommand;
use Acme\TestLibrary\Loans\Commands\TakeBackLoan\TakeBackLoanCommand;
use Acme\TestLibrary\Loans\Models\Loan;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\QueryLimit;
use App\Engine\Goals\GoalCondition;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Engine\Settings\Contracts\Settings;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Contracts\GoalSource;
use Domain\Core\Agents\Contracts\NobodyCanTakeSource;
use Domain\Core\Agents\Contracts\SettledGoalSource;
use Domain\Core\Agents\Contracts\TakenOverGoalSource;
use Domain\Core\Agents\Dto\GoalItem;
use Domain\Core\Agents\Dto\GoalOffer;
use Domain\Core\Agents\Dto\OpenWork;
use Domain\Projects\Contracts\WorkingProjectReader;
use Override;

/**
 * Loans as the goals of agents: the ones an agent has to see returned, and the one it can be given.
 */
final readonly class LoanGoals implements GoalSource, NobodyCanTakeSource, SettledGoalSource, TakenOverGoalSource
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
    public function items(array $actorIds): array
    {
        $held = Loan::query()->heldByAnyOf($actorIds)->unreturned()->mostPressingFirst()
            ->limit(QueryLimit::RECORD_LIMIT)
            ->get();

        return array_values($held->map(self::itemOf(...))->all());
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

        $free = Loan::query()->free()->unreturned()->notLeftBy($actorId)->mostPressingFirst()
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

        foreach (array_chunk($actorIds, QueryLimit::RECORD_LIMIT) as $part) {
            foreach (GoalItem::needed($this->items($part)) as $item) {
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

        $free = Loan::query()->free()->unreturned()->whereKey($record->id)->where('is_nobody_noted', false);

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
            $this->commands->dispatch(new TakeBackLoanCommand($record->id, $actorId, $holderRevision));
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
     * What an agent is told to do about the loan.
     */
    public static function instructionFor(Loan $loan): string
    {
        return self::itemOf($loan)->instruction();
    }

    /**
     * Whether some agent takes new work and is in no project.
     */
    private function hasQualifiedAgent(): bool
    {
        $filters = AgentFilters::all()->listed()->undismissed()->takingNewTasks()->limit(QueryLimit::RECORD_LIMIT);
        $actorIds = $this->agents->findMany($filters)
            ->map(static fn (AgentContract $agent): string => $agent->actorId)
            ->values()
            ->all();

        return count($this->projects->projectsOf($actorIds)) < count($actorIds);
    }

    /**
     * The held loan as a goal, active unless it is paused.
     */
    private static function itemOf(Loan $loan): GoalItem
    {
        $values = [
            'title' => $loan->title,
            'id' => $loan->id,
        ];

        $sentence = __('test_library_loans.prompts.return_loan', [...$values, 'title' => GoalItem::NAME_PLACE]);

        return new GoalItem(
            actorId: $loan->holder_actor_id->get(),
            record: RecordReference::to(Loan::class, $loan->id),
            goal: $loan,
            holderRevision: $loan->holder_revision,
            sentence: $sentence,
            name: $loan->title,
            priority: $loan->priority(),
            isActive: $loan->pause_reason->isEmpty(),
            label: new Some(__('test_library_loans.goal.label', $values)),
            brief: new Some(__('test_library_loans.goal.brief', $values)),
            waitReason: $loan->pause_reason->map(strval(...)),
            restartWords: new Some($sentence),
            ownerActorId: $loan->requester_actor_id->map(strval(...)),
        );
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
