<?php

declare(strict_types=1);

namespace Domain\Rules\Resolvers;

use App\Http\Pages\Resolver;
use Domain\Rules\Data\RuleFiltersData;
use Domain\Rules\Http\Requests\RulesRequest;

/**
 * The filters the Rules page was asked with.
 *
 * @extends Resolver<RuleFiltersData>
 */
final class RuleFiltersResolver extends Resolver
{
    public function __construct(private readonly RulesRequest $request) {}

    public function resolve(): RuleFiltersData
    {
        return $this->request->filters();
    }
}
