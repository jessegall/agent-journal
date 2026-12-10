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
    protected const string PARAMETER = 'plan';

    /**
     * The plan the address names; not found when it does not exist.
     */
    public function record(): Plan
    {
        return $this->store(PlansStore::class)->findOrFail($this->recordId());
    }
}
