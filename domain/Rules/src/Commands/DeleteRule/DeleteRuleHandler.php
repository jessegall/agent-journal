<?php

declare(strict_types=1);

namespace Domain\Rules\Commands\DeleteRule;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Rules\Models\Rule;

#[Handles(DeleteRuleCommand::class)]
final readonly class DeleteRuleHandler extends CommandHandler
{
    /**
     * Deletes the rule.
     */
    public function handle(Rule $rule): void
    {
        $rule->delete();
    }
}
