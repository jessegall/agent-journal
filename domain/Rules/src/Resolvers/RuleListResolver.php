<?php

declare(strict_types=1);

namespace Domain\Rules\Resolvers;

use App\Http\Pages\Resolver;
use Domain\Rules\Contracts\RuleRepository;
use Domain\Rules\Data\RuleList;
use Domain\Rules\Http\Requests\RulesRequest;

/**
 * The page of rules the Rules page's filters find, with the chosen rule.
 *
 * @extends Resolver<RuleList>
 */
final class RuleListResolver extends Resolver
{
    public function __construct(private readonly RuleRepository $rules, private readonly RulesRequest $request) {}

    public function resolve(): RuleList
    {
        return $this->rules->list($this->request->filters()->toDomain());
    }
}
