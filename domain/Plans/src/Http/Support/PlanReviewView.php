<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Support;

use App\Access\Contracts\CurrentAuthorizer;
use App\Agents\Enums\AccessType;
use App\Assignments\AssignmentGroup;
use App\Assignments\Contracts\AssigneeRepository;
use App\Support\Assign\AssigneeName;
use App\Support\IdListPage;
use App\Support\Resolver\Attributes\Resolver;
use Domain\Plans\Data\PlanReviewData;
use Domain\Plans\Data\PlanReviewReceiptData;
use Domain\Plans\Data\PlanWorkPreviewData;
use Domain\Plans\Enums\PlanReviewStatus;
use Domain\Plans\Enums\PlanStatus;
use Domain\Plans\Models\Plan;
use Domain\Plans\Models\PlanReviewEdition;
use Domain\Plans\Resolvers\PlanResolver;
use Domain\Plans\Resolvers\PlanReviewEditionResolver;
use Spatie\LaravelData\Optional;

/**
 * Builds a plan's review for its reader in a bounded read: the actions its state and the caller's grants allow
 * (Edit to ask for and cancel a review, Admin to decide), the number of the review asked for, the latest approval
 * and the latest request for changes. The plan itself is read live: it cannot change while it is under review.
 */
final readonly class PlanReviewView
{
    public const int RECIPIENTS_SHOWN = 20;

    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private PlanReviewEditionResolver $edition,

        // ----------[ Dependencies ]----------

        private CurrentAuthorizer $authorizer,
        private AssigneeRepository $assignees,

    ) {}

    public function of(string $planId): PlanReviewData
    {
        $plan = PlanResolver::one($planId)->resolve();

        $canEdit = $this->authorizer->isAuthorized($plan, AccessType::Edit);
        $canDecide = $this->authorizer->isAuthorized($plan, AccessType::Admin);
        $requested = $this->edition->requestedFor($plan->id)->optional()->resolve()->getOrElse(null);
        $latest = $this->edition->latestFor($plan->id)->optional()->resolve()->getOrElse(null);
        $approval = $this->edition->latestApprovalFor($plan->id)->optional()->resolve()->getOrElse(null);

        return PlanReviewData::from([
            'canRequest' => $canEdit && $plan->status === PlanStatus::Planned,
            'canCancelReview' => $canEdit && $plan->status === PlanStatus::Reviewing,
            'canDecide' => $canDecide && $plan->status === PlanStatus::Reviewing,
            'canCancel' => $canEdit && ! $plan->status->hasEnded(),
            'canFinish' => $canEdit && $plan->status === PlanStatus::Started && $plan->progress->unfinished() === 0,
            'revision' => $plan->revision,
            'work' => $this->workOf($plan, $canEdit),
            'reviewNumber' => $requested?->number,
            'receipt' => self::receiptOrMissing($approval),
            'changesRequested' => $this->changesRequested($latest),
        ]);
    }

    /**
     * What assigning the plan's work would move, from its tallies and one count of its phases, and the first eligible
     * workers; a plan over the one limit can be previewed but not assigned.
     */
    private function workOf(Plan $plan, bool $canEdit): PlanWorkPreviewData
    {
        $planResource = $plan->asResource();

        $phaseCount = $plan->phases()->count();
        $progress = $planResource->progress;

        return PlanWorkPreviewData::from([
            'canAssign' => $canEdit && ! $planResource->status->hasEnded(),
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

    private static function receiptOrMissing(PlanReviewEdition|null $edition): PlanReviewReceiptData|Optional
    {
        if ($edition === null) {
            return Optional::create();
        }

        return self::receiptOf($edition);
    }

    private static function receiptOf(PlanReviewEdition $edition): PlanReviewReceiptData
    {
        $editionResource = $edition->asResource();

        $payloads = array_filter([
            'editionNumber' => $editionResource->number,
            'decidedByType' => $editionResource->decidedByType,
            'decidedById' => $editionResource->decidedById,
            'decidedAt' => $editionResource->decidedAt,
            'isHistorical' => $editionResource->isHistorical,
            'reason' => $editionResource->decisionReason,
        ], fn (mixed $receiptValue) => $receiptValue !== null);

        return PlanReviewReceiptData::from($payloads);
    }

    private function changesRequested(PlanReviewEdition|null $latest): PlanReviewReceiptData|Optional
    {
        if ($latest === null || $latest->status !== PlanReviewStatus::ChangesRequested) {
            return Optional::create();
        }

        return self::receiptOf($latest);
    }
}
