<?php

declare(strict_types=1);

namespace Domain\Rules\Commands\DenyRule;

use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\ResolvesAs;
use App\Support\Resolver\ModelResolver;
use Domain\Rules\Commands\Support\RuleCommandHandler;
use Domain\Rules\Models\Rule;
use Domain\Rules\Resolvers\RuleResolver;

/**
 * Denies the rule once, under its row lock, and notifies listeners once that has committed.
 */
final readonly class DenyRuleHandler extends RuleCommandHandler
{
    /**
     * @param  RuleResolver<Rule>  $rule
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[ResolvesAs(ModelResolver::ONE), Locked]
        private RuleResolver $rule,

    ) {}

    public function handle(DenyRuleCommand $command): void
    {
        $rule = $this->rule->resolve();
        $rule->deny();
    }
}
