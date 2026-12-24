<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Requests;

use App\Http\Requests\RecordRequest;
use Domain\Plans\Models\Plan;
use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * The request of a page about one plan.
 */
#[Scoped]
class PlanRequest extends RecordRequest
{
    /**
     * The plan the address names; not found when it does not exist.
     */
    #[Override]
    public function record(): Plan
    {
        return once(fn (): Plan => Plan::query()->findOrFail($this->recordId()));
    }

    /**
     * The route value that holds the plan's id.
     */
    #[Override]
    protected function routeParameter(): string
    {
        return 'plan';
    }
}
