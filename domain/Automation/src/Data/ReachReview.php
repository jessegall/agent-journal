<?php

declare(strict_types=1);

namespace Domain\Automation\Data;

/**
 * The answers available to a particular viewer of a blocked automation.
 */
final readonly class ReachReview
{
    public function __construct(public bool $mayApprove, public bool $mayDecline) {}
}
