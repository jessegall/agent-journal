<?php

declare(strict_types=1);

namespace Domain\Rules\Http\Requests;

use App\Http\Requests\RecordRequest;
use Domain\Rules\Models\Rule;
use Domain\Rules\RulesStore;

/**
 * The request of a page about one rule.
 */
final class RuleRequest extends RecordRequest
{
    /**
     * The rule the address names; not found when it does not exist.
     */
    public function record(): Rule
    {
        return $this->makeStore(RulesStore::class)->findOrFail($this->recordId());
    }

    /**
     * The route value that holds the rule's id.
     */
    protected function routeParameter(): string
    {
        return 'rule';
    }
}
