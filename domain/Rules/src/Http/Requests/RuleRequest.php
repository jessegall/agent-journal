<?php

declare(strict_types=1);

namespace Domain\Rules\Http\Requests;

use App\Http\Requests\RecordRequest;
use Domain\Rules\Models\Rule;
use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * The request of a page about one rule.
 */
#[Scoped]
class RuleRequest extends RecordRequest
{
    /**
     * The rule the address names; not found when it does not exist.
     */
    #[Override]
    public function record(): Rule
    {
        return once(fn (): Rule => Rule::query()->findOrFail($this->recordId()));
    }

    /**
     * The route value that holds the rule's id.
     */
    #[Override]
    protected function routeParameter(): string
    {
        return 'rule';
    }
}
