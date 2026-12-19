<?php

declare(strict_types=1);

namespace Domain\Plans\Http;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Comments\CommentsDomain;
use Domain\Comments\Contracts\CommentTarget;
use Domain\Plans\Models\Plan;
use Override;

/**
 * Offers Comment in the menu of a plan.
 */
#[RequiresOptionalDomain(CommentsDomain::class)]
final readonly class PlanCommentTarget extends CommentTarget
{
    #[Override]
    public static function recordClass(): string
    {
        return Plan::class;
    }

    #[Override]
    public static function isLeading(): bool
    {
        return true;
    }
}
