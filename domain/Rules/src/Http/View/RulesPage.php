<?php

declare(strict_types=1);

namespace Domain\Rules\Http\View;

use App\Http\Pages\Attributes\Resolver;
use Domain\Rules\Data\RuleFiltersData;
use Domain\Rules\Data\RuleList;
use Domain\Rules\Resolvers\RuleFiltersResolver;
use Domain\Rules\Resolvers\RuleListResolver;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Rules page: the filters it was asked with, and the page of rules they find with the chosen rule.
 */
#[TypeScript]
final class RulesPage extends Data
{
    public function __construct(
        #[Resolver(RuleFiltersResolver::class)]
        public readonly RuleFiltersData $filters,
        #[Resolver(RuleListResolver::class)]
        public readonly RuleList $rules,
    ) {}
}
