<?php

declare(strict_types=1);

namespace Domain\Rules\Commands\UpdateRule;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Rules\Data\UpdateRuleData;
use Domain\Rules\Enums\RuleStatus;
use Domain\Rules\Models\Rule;

#[Handles(UpdateRuleCommand::class)]
final readonly class UpdateRuleHandler extends CommandHandler
{
    /**
     * Updates the rule with the given changes; only a user approves a rule or changes one that holds.
     */
    public function handle(Actor $actor, Rule $rule, UpdateRuleData $data): Rule
    {
        $rule->assertChangeableBy($actor);

        if ($data->status === RuleStatus::Active) {
            $rule->assertApprovableBy($actor);
        }

        $rule->updateWith($data);

        return $rule;
    }
}
