<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Support;

use App\Assignments\AssignmentGroup;
use App\Assignments\Contracts\AssigneeSource;
use App\Support\Assign\AssigneeName;
use App\Support\IdListPage;
use Domain\Plans\Data\PlanReviewData;
use Domain\Plans\Data\PlanReviewReceiptData;
use Domain\Plans\Data\PlanWorkPreviewData;
use Domain\Plans\Enums\PlanReviewStatus;
use Domain\Plans\Enums\PlanStatus;
use Domain\Plans\Models\Plan;
use Domain\Plans\Models\PlanReviewEdition;
use Domain\Plans\Resolvers\PlanResolver;
use PhpOption\Option;
use Spatie\LaravelData\Optional;

/**
 * Builds a plan's review for its reader in a bounded read: the actions its state allows, the number of the review asked for, the latest approval
 * and the latest request for changes. The plan itself is read live: it cannot change while it is under review.
 *
 * @deprecated
 */
final readonly class PlanReviewView
{
    public const int RECIPIENTS_SHOWN = 20;

    public function __construct(
        private AssigneeSource $assignees,
    ) {}

    public function of(string $planId): PlanReviewData
    {
        $plan = PlanResolver::one($planId)->resolve();

        $changes = Option::fromValue($plan->latestReview)->filter(
            static fn (PlanReviewEdition $edition) => $edition->status === PlanReviewStatus::ChangesRequested,
        );

        return PlanReviewData::from([
            'canRequest' => $plan->status === PlanStatus::Planned,
            'canCancelReview' => $plan->status === PlanStatus::Reviewing,
            'canDecide' => $plan->status === PlanStatus::Reviewing,
            'canCancel' => ! $plan->status->hasEnded(),
            'canFinish' => $plan->status === PlanStatus::Started && $plan->progress->unfinished() === 0,
            'revision' => $plan->revision,
            'work' => $this->workOf($plan),
            'reviewNumber' => $plan->requestedReview?->number,
            'receipt' => self::receiptOrMissing(Option::fromValue($plan->latestApproval)),
            'changesRequested' => self::receiptOrMissing($changes),
        ]);
    }

    /**
     * What assigning the plan's work would move, from its tallies and one count of its phases, and the first eligible
     * workers; a plan over the one limit can be previewed but not assigned.
     */
    private function workOf(Plan $plan): PlanWorkPreviewData
    {
        $planResource = $plan->asResource();

        $phaseCount = $plan->phases->count();
        $progress = $planResource->progress;

        return PlanWorkPreviewData::from([
            'canAssign' => ! $planResource->status->hasEnded(),
            'phaseCount' => $phaseCount,
            'taskCount' => $progress->total,
            'movingTasks' => $progress->unfinished(),
            'stayingTasks' => $progress->finished + $progress->cancelled,
            'isOverLimit' => 1 + $phaseCount + $progress->total > AssignmentGroup::LARGEST,
            'recipients' => $this->recipients(),
        ]);
    }

    /**
     * The agents a plan's work may be handed to, the first page of them.
     *
     * @return list<AssigneeName>
     */
    private function recipients(): array
    {
        return $this->assignees->eligible('agent', new IdListPage(null, self::RECIPIENTS_SHOWN))->items;
    }

    /**
     * @param  Option<PlanReviewEdition>  $edition
     */
    private static function receiptOrMissing(Option $edition): PlanReviewReceiptData|Optional
    {
        if ($edition->isEmpty()) {
            return Optional::create();
        }

        return PlanReviewReceiptData::receiptOf($edition->get());
    }
}
