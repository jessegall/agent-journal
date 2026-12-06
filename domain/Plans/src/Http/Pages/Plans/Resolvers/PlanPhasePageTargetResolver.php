<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Pages\Plans\Resolvers;

use App\Http\Pages\PageDataResolver;
use App\Support\Time\Contracts\VerificationTiming;
use Domain\Plans\Data\PhaseCheckData;
use Domain\Plans\Data\PlanPhasePageTargetData;
use Domain\Plans\Http\Requests\PhaseRequest;
use Domain\Plans\Http\Support\PlanOutline;
use Domain\Plans\Models\Phase;
use Domain\Plans\Models\PhaseCheck;
use Illuminate\Container\Attributes\Scoped;
use Spatie\LaravelData\Optional;

/**
 * The phase a phase page is about: its tallies, the page of its tasks the address asks for and its latest check.
 *
 * @extends PageDataResolver<PlanPhasePageTargetData>
 */
#[Scoped]
final class PlanPhasePageTargetResolver extends PageDataResolver
{
    public function __construct(
        private readonly PhaseRequest $request,
        private readonly PlanOutline $outline,
        private readonly VerificationTiming $timing,
    ) {}

    protected function resolveValue(): PlanPhasePageTargetData
    {
        $phase = $this->request->phase();
        $outlinePage = $this->request->outlinePageRequest();
        $progress = $phase->progress;
        $currentNumber = Phase::resolveCurrentNumbersOf([$phase->plan_id])[$phase->plan_id] ?? null;

        return PlanPhasePageTargetData::from([
            'planNumber' => (string) $phase->plan->number,
            'planTitle' => $phase->plan->title,
            'number' => (string) $phase->number,
            'title' => $phase->title,
            'finishedTasks' => $progress->finished,
            'cancelledTasks' => $progress->cancelled,
            'totalTasks' => $progress->total,
            'isCurrent' => $currentNumber === $phase->number,
            'canRunChecks' => $this->timing->forCaller()->isAllowed(),
            'tasks' => $this->outline->tasksOf($phase, $outlinePage->tasksAfter, $outlinePage->revision),
            'checkReceipt' => self::checkReceiptOf($phase),
        ]);
    }

    /**
     * The phase's latest check receipt, and whether it came after the phase's tallies last moved, which a placed or
     * changed task does.
     */
    private static function checkReceiptOf(Phase $phase): PhaseCheckData|Optional
    {
        $phaseResource = $phase->asResource();

        $check = PhaseCheck::query()->ofPhase($phase)->newestRecordedFirst()->first();

        if ($check === null) {
            return Optional::create();
        }

        return PhaseCheckData::from([
            'operation' => $check->operation,
            'outcome' => $check->outcome,
            'recordedAt' => $check->recorded_at,
            'isAfterLastChange' => $phaseResource->updatedAt === null
                || $check->recorded_at->greaterThanOrEqualTo($phaseResource->updatedAt),
        ]);
    }
}
