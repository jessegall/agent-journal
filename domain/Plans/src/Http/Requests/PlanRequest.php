<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Requests;

use App\Http\Requests\RecordRequest;
use Domain\Plans\Models\Plan;
use Domain\Plans\PlansStore;

/**
 * The request of a page about one plan.
 */
final class PlanRequest extends RecordRequest
{
    /**
     * The plan the address names; not found when it does not exist.
     */
    public function record(): Plan
    {
        return $this->makeStore(PlansStore::class)->findOrFail($this->recordId());
    }

    /**
     * The route value that holds the plan's id.
     */
    protected function routeParameter(): string
    {
        return 'plan';
    }
}
