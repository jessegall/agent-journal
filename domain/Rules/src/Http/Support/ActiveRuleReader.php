<?php

declare(strict_types=1);

namespace Domain\Rules\Http\Support;

use App\Agents\Dtos\AgentText;
use App\Support\Resolver\Attributes\Resolver;
use Domain\Rules\Models\Rule;
use Domain\Rules\Resolvers\RuleResolver;

/**
 * The named read of the rules that hold now.
 */
final readonly class ActiveRuleReader
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private RuleResolver $rule,

    ) {}

    /**
     * @return list<AgentText>
     */
    public function reminders(): array
    {
        return array_map(
            fn (Rule $rule) => AgentText::of('rules.reminder', ['number' => $rule->number, 'text' => $rule->text]),
            $this->all(),
        );
    }

    /**
     * Every rule that holds now, oldest first.
     *
     * @return list<Rule>
     */
    public function all(): array
    {
        return $this->rule->activeOldestFirst()->resolve();
    }
}
