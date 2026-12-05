<?php

declare(strict_types=1);

namespace Tests\Fixtures\PublicContracts\Plans\Api;

use Tests\Fixtures\PublicContracts\Plans\TaskItem;

final readonly class PlanCard
{
    /**
     * @param  list<TaskItem>  $records
     */
    public function __construct(public array $records) {}
}
