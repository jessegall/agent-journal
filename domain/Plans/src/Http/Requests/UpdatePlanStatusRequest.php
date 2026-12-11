<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Requests;

use App\Http\Requests\RecordRequest;
use Domain\Plans\Data\UpdatePlanData;
use Domain\Plans\Enums\PlanStatus;
use Domain\Plans\Models\Plan;
use Domain\Plans\PlansStore;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

/**
 * The request that moves a plan to another status: the plan the address names and its new status.
 */
final class UpdatePlanStatusRequest extends RecordRequest
{
    /**
     * The rules the fields follow.
     *
     * @return array<string, list<string|Enum>>
     */
    public function rules(): array
    {
        $status = Rule::enum(PlanStatus::class);

        return [
            'status' => ['required', $status],
        ];
    }

    /**
     * The update the request asks for: the plan's new status.
     */
    public function update(): UpdatePlanData
    {
        return UpdatePlanData::from($this->validated());
    }

    /**
     * The plan the address names; not found when it does not exist.
     */
    public function record(): Plan
    {
        return $this->store(PlansStore::class)->findOrFail($this->recordId());
    }

    /**
     * The route value that holds the plan's id.
     */
    protected function routeParameter(): string
    {
        return 'plan';
    }
}
