<?php

declare(strict_types=1);

namespace Domain\Rules\Http\View;

use Domain\Rules\Contracts\RuleLookup;
use Domain\Rules\Data\RuleFiltersData;
use Domain\Rules\Data\RuleList;
use Domain\Rules\Http\Requests\RulesRequest;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Lazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Rules page: the filters it was asked with, and the page of rules they find with the chosen rule.
 */
#[TypeScript]
final class RulesPage extends Data
{
    public readonly RuleFiltersData $filters;

    public readonly Lazy|RuleList $rules;

    public function __construct(
        // ----------[ Dependencies ]----------

        #[Hidden, FromContainer(RuleLookup::class)]
        public readonly RuleLookup $resolver,
        #[Hidden, FromContainer(RulesRequest::class)]
        public readonly RulesRequest $request,
    ) {
        $this->filters = $this->request->filters();
        $this->rules = Lazy::closure(fn () => $this->resolveRules());
    }

    // ----------[ Resolvers ]----------

    private function resolveRules(): RuleList
    {
        return $this->resolver->list($this->filters->toDomain());
    }
}
