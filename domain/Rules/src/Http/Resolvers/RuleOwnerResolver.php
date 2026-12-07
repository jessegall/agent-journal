<?php

declare(strict_types=1);

namespace Domain\Rules\Http\Resolvers;

use App\Support\Resolver\AbstractResolver;
use Domain\Rules\Http\Requests\ReviewRuleRequest;
use Domain\Rules\Models\Rule;
use Domain\Rules\Resolvers\RuleResolver;
use Illuminate\Container\Attributes\Scoped;

/**
 * The owner a reviewed rule is approved for: the project the viewer chose, or else the rule's own owner.
 *
 * @extends AbstractResolver<string>
 */
#[Scoped]
final class RuleOwnerResolver extends AbstractResolver
{
    public function __construct(private readonly ReviewRuleRequest $request) {}

    protected function resolveValue(): string
    {
        return $this->request->selectedProject()->getOrCall($this->ruleOwner(...));
    }

    private function ruleOwner(): string
    {
        return RuleResolver::ownerKeyFor($this->request->ruleId())->resolve();
    }
}
