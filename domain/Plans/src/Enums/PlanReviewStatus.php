<?php

declare(strict_types=1);

namespace Domain\Plans\Enums;

/**
 * Where a review edition stands: asked for, approved, sent back with changes requested, or cancelled.
 *
 * @deprecated
 */
enum PlanReviewStatus: string
{
    case Requested = 'requested';
    case Approved = 'approved';
    case ChangesRequested = 'changes_requested';
    case Cancelled = 'withdrawn';
}
