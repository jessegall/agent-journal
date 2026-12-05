<?php

declare(strict_types=1);

namespace Domain\Rules\Http\Resolvers;

use App\Http\Pages\Resolver;
use Domain\Rules\Http\Requests\ReviewRuleRequest;
use Domain\Rules\Models\Rule;

/**
 * The owner a reviewed rule is approved for: the project the viewer chose, or else the rule's own owner.
 *
 * @extends Resolver<string>
 */
final class RuleOwnerResolver extends Resolver
{
    public function __construct(private readonly ReviewRuleRequest $request) {}

    public function resolve(): string
    {
        return $this->request->chosenProject()->getOrCall($this->ruleOwner(...));
    }

    private function ruleOwner(): string
    {
        return Rule::resolveOwnerKeyOf($this->request->ruleId());
    }
}
