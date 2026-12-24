<?php

declare(strict_types=1);

namespace Domain\Automation\Support;

use App\Engine\Actors\Contracts\Actor;
use Domain\Automation\Data\ReachReview;
use Domain\Automation\Models\Automation;
use Domain\Automation\Policies\AutomationPolicy;

/**
 * Reads which automations wait for a decision on their reach, and what the viewer may answer.
 */
final readonly class ReachReviewReader
{
    public function __construct(private AutomationPolicy $policy, private AutomationAccess $access) {}

    /**
     * The answers the viewer may give to those that are held back, by the id of the automation.
     *
     * @param  Actor  $viewer
     * @param  list<string>  $ids
     * @return array<string, ReachReview>
     */
    public function reviewsFor(Actor $viewer, array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $reviews = [];

        foreach (Automation::query()->whereKey($ids)->heldBack()->get() as $automation) {
            if ($this->policy->view($viewer, $automation)) {
                $reviews[$automation->id] = new ReachReview(
                    $this->access->mayApprove($viewer, $automation),
                    $this->access->mayDecline($viewer, $automation),
                );
            }
        }

        return $reviews;
    }
}
