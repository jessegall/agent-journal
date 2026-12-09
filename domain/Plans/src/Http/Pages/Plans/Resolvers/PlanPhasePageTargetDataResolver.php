<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Pages\Plans\Resolvers;

use App\Http\Pages\PageDataResolver;
use App\Support\Time\Contracts\VerificationTiming;
use Domain\Plans\Data\PhaseVerificationData;
use Domain\Plans\Data\PlanPhasePageTargetData;
use Domain\Plans\Http\Requests\PhaseRequest;
use Domain\Plans\Models\Phase;
use Domain\Plans\Models\PhaseVerification;
use Domain\Plans\Resolvers\PhaseResolver;
use Illuminate\Container\Attributes\Scoped;
use Spatie\LaravelData\Optional;

/**
 * The phase a phase page is about: its tallies, the page of its tasks the address asks for and its latest check.
 *
 * @extends PageDataResolver<PlanPhasePageTargetData>
 */
#[Scoped]
final class PlanPhasePageTargetDataResolver extends PageDataResolver
{
    public function __construct(
        private readonly PhaseRequest $request,
        private readonly VerificationTiming $timing,
    ) {}

    protected function resolveValue(): PlanPhasePageTargetData
    {
        $phase = $this->request->phase();
        $currentNumber = PhaseResolver::currentNumbersFor($phase->plan_id)->resolve()[$phase->plan_id] ?? null;

        return PlanPhasePageTargetData::from([
            'planNumber' => (string) $phase->plan->number,
            'planTitle' => $phase->plan->title,
            'number' => (string) $phase->number,
            'title' => $phase->title,
            'progress' => $phase->progress,
            'isCurrent' => $currentNumber === $phase->number,
            'canRunChecks' => $this->timing->forCaller()->isAllowed(),
            'checkReceipt' => self::verificationReceiptOf($phase),
        ]);
    }

    /**
     * The phase's latest check receipt, and whether it came after the phase's tallies last moved, which a placed or
     * changed task does.
     */
    private static function verificationReceiptOf(Phase $phase): PhaseVerificationData|Optional
    {
        $phaseResource = $phase->asResource();

        $verification = PhaseVerification::query()->ofPhase($phase)->newestRecordedFirst()->first();

        if ($verification === null) {
            return Optional::create();
        }

        return PhaseVerificationData::from([
            'operation' => $verification->operation,
            'outcome' => $verification->outcome,
            'recordedAt' => $verification->recorded_at,
            'isAfterLastChange' => $phaseResource->updatedAt === null
                || $verification->recorded_at->greaterThanOrEqualTo($phaseResource->updatedAt),
        ]);
    }
}
