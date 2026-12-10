<?php

declare(strict_types=1);

namespace Domain\Rules\Commands\CreateRule;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Rules\Data\CreateRuleData;
use Domain\Rules\Models\Rule;

#[Handles(CreateRuleCommand::class)]
final readonly class CreateRuleHandler extends CommandHandler
{
    /**
     * Creates the rule with the next number.
     */
    public function handle(Actor $actor, CreateRuleData $data): Rule
    {
        return Rule::create($actor, $data);
    }
}
