<?php

declare(strict_types=1);

namespace Domain\Rules\Commands\ApproveRule;

use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Locked;
use Domain\Rules\Commands\Support\RuleCommandHandler;
use Domain\Rules\Models\Rule;
use Domain\Rules\Resolvers\RuleResolver;

/**
 * Approves the rule once, under its row lock, and notifies listeners once that has committed.
 */
final readonly class ApproveRuleHandler extends RuleCommandHandler
{
    /**
     * @param  RuleResolver<Rule>  $rule
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind(Bind::ONE), Locked]
        private RuleResolver $rule,

    ) {}

    public function handle(ApproveRuleCommand $command): void
    {
        $rule = $this->rule->resolve();
        $rule->approveBy($command->dispatchedBy(), $command->owner());
    }
}
