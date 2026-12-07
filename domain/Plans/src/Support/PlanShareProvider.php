<?php

declare(strict_types=1);

namespace Domain\Plans\Support;

use App\Projects\Dtos\ProjectOwner;
use App\Records\Contracts\ShareBudget;
use App\Records\Contracts\ShareRecordProvider;
use App\Records\Exceptions\RecordUnavailable;
use App\Support\Data\RecordIdentity;
use App\Support\Resolver\Attributes\Resolver;
use App\Support\ShareContentRequest;
use App\Support\SharedContent;
use App\Support\ShareRecordCard;
use App\Support\ShareRecordPage;
use App\Support\ShareRelationRequest;
use App\Support\ShareSelection;
use App\Support\ShareTargetRequest;
use Domain\Plans\Models\Plan;
use Domain\Plans\Resolvers\PlanResolver;

/**
 * Plans for a public share, as summary roots: the title and state only, never a phase or a task. The records linked
 * to a plan are read by their own providers, so Plans names none of their owners.
 */
final readonly class PlanShareProvider implements ShareRecordProvider
{
    private const array SUMMARY_COLUMNS = [
        'id',
        'title',
        'state',
    ];

    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private PlanResolver $plan,

    ) {}

    public function canDisclose(RecordIdentity $record): bool
    {
        return $record->type === Plan::linkType() && PlanResolver::option($record->id)->exists();
    }

    /**
     * @throws RecordUnavailable when the plan is missing
     */
    public function ownerOf(RecordIdentity $record): ProjectOwner
    {
        $plan = PlanResolver::option($record->id)->resolve()->getOrThrow(RecordUnavailable::forActor($record));

        return $plan->projectOwner();
    }

    /**
     * @throws RecordUnavailable when the plan is missing
     */
    public function preview(ShareSelection $selection, ShareBudget $budget): ShareRecordCard
    {
        return $this->summaryOf($selection->root, $budget)->shareCard;
    }

    public function readTargets(ShareTargetRequest $read, ShareBudget $budget): ShareRecordPage
    {
        $cards = $this->publishedCards($read);

        $publishedPlanIds = array_map(fn (ShareRecordCard $card) => $card->record->id, $cards);

        foreach ($cards as $card) {
            $budget->chargeMetadata($card->title);
        }

        $targets = collect($read->targets)->reject(fn (RecordIdentity $target) => in_array($target->id, $publishedPlanIds, true))->all();

        $ineligible = array_values(
            $targets,
        );

        return new ShareRecordPage(
            $cards,
            $ineligible,
        );
    }

    public function readRelated(ShareRelationRequest $read, ShareBudget $budget): ShareRecordPage
    {
        return new ShareRecordPage([], []);
    }

    /**
     * @throws RecordUnavailable when the plan is missing
     */
    public function content(ShareContentRequest $read, ShareBudget $budget): SharedContent
    {
        $plan = $this->summaryOf($read->record, $budget);
        $summary = $plan->shareSummary;
        $budget->chargeText(strlen($summary));

        return new SharedContent($plan->shareCard, $summary);
    }

    /**
     * @throws RecordUnavailable
     */
    private function summaryOf(RecordIdentity $record, ShareBudget $budget): Plan
    {
        if ($this->hasWrongPlanType($record)) {
            throw RecordUnavailable::forActor($record);
        }

        $plan = PlanResolver::option($record->id)->resolve()->getOrThrow(RecordUnavailable::forActor($record));
        $budget->chargeMetadata($plan->title);

        return $plan;
    }

    /** @return list<ShareRecordCard> */
    private function publishedCards(ShareTargetRequest $read): array
    {
        $planTargets = array_filter($read->targets, fn (RecordIdentity $target) => $target->type === Plan::linkType());
        $planIds = array_map(fn (RecordIdentity $target) => $target->id, $planTargets);
        $ids = array_values($planIds);

        $plans = $this->plan->amongWithColumns($ids, self::SUMMARY_COLUMNS)->many()->resolve();

        return [...$plans->map(fn (Plan $plan) => $plan->share_card)];
    }

    private function hasWrongPlanType(\App\Support\Data\RecordIdentity $record): bool
    {
        return $record->type !== Plan::linkType();
    }
}
