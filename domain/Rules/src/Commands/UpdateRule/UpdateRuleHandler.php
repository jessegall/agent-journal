<?php

declare(strict_types=1);

namespace Domain\Rules\Commands\UpdateRule;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Rules\Data\UpdateRuleData;
use Domain\Rules\Models\Rule;

#[Handles(UpdateRuleCommand::class)]
final readonly class UpdateRuleHandler extends CommandHandler
{
    /**
     * Updates the rule with the given changes.
     */
    public function handle(Rule $rule, UpdateRuleData $data): Rule
    {
        $rule->updateWith($data);

        return $rule;
    }
}
