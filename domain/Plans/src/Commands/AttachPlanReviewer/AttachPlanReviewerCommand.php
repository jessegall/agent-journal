<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\AttachPlanReviewer;

use App\Actors\ActorReference;
use App\Bus\Command;

/**
 * Puts a plan's review on one reviewer's stack; only a review request runs it.
 *
 * @extends Command<null>
 */
final readonly class AttachPlanReviewerCommand extends Command
{
    public function __construct(
        public string $planId,
        public int $planNumber,
        public ActorReference $reviewer,
    ) {}
}
