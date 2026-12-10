<?php

declare(strict_types=1);

namespace Domain\Plans\Dtos\Support;

use App\Support\Resolver\RecordPage;

/**
 * One page of a list of plans.
 *
 * @deprecated
 */
final readonly class PlanListPageSelection
{
    public function __construct(
        public PlanListQuery $list,
        public RecordPage $page,
    ) {}
}
