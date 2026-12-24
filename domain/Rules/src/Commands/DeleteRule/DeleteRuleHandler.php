<?php

declare(strict_types=1);

namespace Domain\Rules\Commands\DeleteRule;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Rules\Models\Rule;

#[Handles(DeleteRuleCommand::class)]
final readonly class DeleteRuleHandler extends CommandHandler
{
    /**
     * Deletes the rule; only a user deletes one that holds.
     */
    public function handle(Actor $actor, Rule $rule): void
    {
        $rule->assertChangeableBy($actor);
        $rule->delete();
    }
}
