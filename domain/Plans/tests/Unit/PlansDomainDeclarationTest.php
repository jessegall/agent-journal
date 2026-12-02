<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Unit;

use Domain\Plans\PlansDomain;
use Domain\Tasks\TasksDomain;
use PHPUnit\Framework\TestCase;
use Tests\Support\Assertions\AssertsDomainDeclarations;

/**
 * The Plans domain describes itself, requires only the domains that were approved and exports its listed types.
 */
final class PlansDomainDeclarationTest extends TestCase
{
    use AssertsDomainDeclarations;

    public function test_it_describes_itself_requires_only_what_was_approved_and_exports_its_listed_types(): void
    {
        $this->assertDeclares(new PlansDomain(), [TasksDomain::class], [
            'PlanStarted',
            'PlanProgressChanged',
            'PlanReviewRequested',
            'PlanReviewCancelled',
            'PlanReviewDecided',
            'PlanReviewStatus',
            'PlanResolver',
            'StartPlanCommand',
            'AssignPlanWorkCommand',
            'ReassignPlanWorkCommand',
            'UnassignPlanWorkCommand',
            'PlanMissing',
            'StartRefused',
            'PlanFilters',
            'PlanList',
            'PlanSelection',
            'PlanCard',
            'AssignedPlanFilters',
            'AssignedPlanList',
            'PlanProgress',
            'PlanType',
            'PlanStatus',
            'PlanFinished',
            'PlanCancelled',
            'PlanDetails',
            'PhaseDetails',
            'PhaseMissing',
        ]);
    }
}
