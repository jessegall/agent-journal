<?php

declare(strict_types=1);

namespace Domain\Plans\Dtos\Support;

use App\Support\Resolver\RecordPage;

/**
 * One page of a list of plans.
 */
final readonly class PlanListPageSelection
{
    public function __construct(
        public PlanListQuery $list,
        public RecordPage $page,
    ) {}
}
