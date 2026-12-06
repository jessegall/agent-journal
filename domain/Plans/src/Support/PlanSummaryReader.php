<?php

declare(strict_types=1);

namespace Domain\Plans\Support;

use App\Http\Navigation\Enums\Icon;
use App\Projects\Dtos\ProjectOwner;
use App\Records\Contracts\SummaryProvider;
use App\Records\Dtos\RecordSummary;
use App\Records\Dtos\SummaryLine;
use App\Records\Dtos\SummaryPage;
use App\Records\Dtos\SummaryProgress;
use App\Records\Exceptions\RecordUnavailable;
use App\Support\Resolver\Attributes\Resolver;
use Domain\Plans\Dtos\PlanCard;
use Domain\Plans\Models\Phase;
use Domain\Plans\Models\Plan;
use Domain\Plans\Repositories\PlanRepository;
use Domain\Plans\Resolvers\PhaseResolver;
use Domain\Plans\Resolvers\PlanResolver;
use Illuminate\Support\Collection;

/**
 * Plans as a short card shows them: the title, the phase a plan is at (the first unfinished one, as every plan card
 * reads it) and how many of its tasks are done, with its page; a plan with no phases shows no progress at all. One
 * plan is read by its id, a batch in one query with the titles of their phases.
 */
final readonly class PlanSummaryReader implements SummaryProvider
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private PlanResolver $plan,

        #[Resolver]
        private PhaseResolver $phase,

        // ----------[ Dependencies ]----------

        private PlanRepository $plans,

    ) {}

    public function icon(): Icon
    {
        return Icon::Plan;
    }

    public function requireReadable(string $id): RecordSummary
    {
        $unavailable = RecordUnavailable::forModel(Plan::class, $id);
        $plan = $this->plan->ofId($id)->refusing($unavailable)->one()->resolve();

        return $this->summaries($plan->newCollection([$plan]))[0];
    }

    public function ownerOf(string $id): ProjectOwner
    {
        $unavailable = RecordUnavailable::forModel(Plan::class, $id);
        $plan = $this->plan->ofId($id)->refusing($unavailable)->one()->resolve();

        return $plan->projectOwner();
    }

    public function visibleSummaries(array $ids): array
    {
        $plans = $this->plan->collection(...$ids)->resolve();

        return $this->summaries($plans);
    }

    /**
     * @param  Collection<int, Plan>  $plans
     * @return list<RecordSummary>
     */
    private function summaries(Collection $plans): array
    {
        $titles = [];

        $planIds = array_values($plans->map(static fn (Plan $plan) => $plan->id)->all());
        $phases = $this->phase->forPlans($planIds)->many()->resolve();

        foreach ($phases as $phase) {
            $titles["{$phase->plan_id}:{$phase->number}"] = $phase->title;
        }

        $cardsOfPlans = $this->plans->cardsOfPlans($plans);

        return array_map(
            fn (PlanCard $card) => self::summary($card, $titles["{$card->id}:{$card->currentPhase}"] ?? null),
            $cardsOfPlans,
        );
    }

    private static function summary(PlanCard $plan, string|null $currentPhaseTitle): RecordSummary
    {
        $page = new SummaryPage('plans.plan', 'plan', (string) $plan->number);

        if ($plan->currentPhase === null) {
            $noPhases = [new SummaryLine('phase', 'No phases yet')];

            return new RecordSummary($plan->id, $plan->title, lines: $noPhases, page: $page);
        }

        $phase = $plan->progress->isComplete()
            ? 'All phases complete'
            : $currentPhaseTitle ?? "Phase {$plan->currentPhase}";

        $progress = SummaryProgress::forCounts($plan->progress->finished, $plan->progress->total);

        return new RecordSummary(
            $plan->id,
            $plan->title,
            lines: [new SummaryLine('phase', $phase)],
            progress: $progress,
            page: $page,
        );
    }
}
