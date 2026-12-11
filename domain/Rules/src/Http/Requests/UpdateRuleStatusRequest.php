<?php

declare(strict_types=1);

namespace Domain\Rules\Http\Requests;

use App\Http\Requests\RecordRequest;
use Domain\Rules\Data\UpdateRuleData;
use Domain\Rules\Enums\RuleStatus;
use Domain\Rules\Models\Rule;
use Domain\Rules\RulesStore;
use Illuminate\Validation\Rule as ValidationRule;
use Illuminate\Validation\Rules\Enum;

/**
 * The request that approves or denies a rule: the rule the address names and its new status.
 */
final class UpdateRuleStatusRequest extends RecordRequest
{
    /**
     * The rules the fields follow.
     *
     * @return array<string, list<string|Enum>>
     */
    public function rules(): array
    {
        $status = ValidationRule::enum(RuleStatus::class);

        return [
            'status' => ['required', $status],
        ];
    }

    /**
     * The update the request asks for: the rule's new status.
     */
    public function update(): UpdateRuleData
    {
        return UpdateRuleData::from($this->validated());
    }

    /**
     * The rule the address names; not found when it does not exist.
     */
    public function record(): Rule
    {
        return $this->store(RulesStore::class)->findOrFail($this->recordId());
    }

    /**
     * The route value that holds the rule's id.
     */
    protected function routeParameter(): string
    {
        return 'rule';
    }
}
