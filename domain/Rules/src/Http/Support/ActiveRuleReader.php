<?php

declare(strict_types=1);

namespace Domain\Rules\Http\Support;

use App\Agents\Dtos\AgentText;
use Domain\Rules\Models\Rule;
use Domain\Rules\Resolvers\ActiveRuleResolver;

/**
 * The named read of the rules that hold now.
 */
final readonly class ActiveRuleReader
{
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
        return ActiveRuleResolver::now()->resolve();
    }
}
