<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Support;

use Domain\Plans\Contracts\PlansApi;
use Domain\Plans\Enums\PlanStatus;
use PHPUnit\Framework\Assert;
use Tests\Support\Journal\AssertableJournal;
use Tests\Support\Journal\Seen;

/**
 * What a journal can be asserted on for plans.
 */
final class PlanAssertableJournal extends AssertableJournal
{
    public function __construct(Seen $seen, private readonly PlansApi $plans)
    {
        parent::__construct($seen);
    }

    /**
     * Asserts the plan has the status.
     */
    public function assertPlanHasStatus(string $planId, PlanStatus $status): self
    {
        Assert::assertSame($status, $this->plans->findOrFailById($planId)->status);

        return $this;
    }
}
