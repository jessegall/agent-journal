<?php

declare(strict_types=1);

namespace Domain\Rules\Mcp\Tools;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Command;
use App\Mcp\CommandTool;
use Domain\Rules\Commands\UpdateRule\UpdateRuleCommand;
use Domain\Rules\Data\UpdateRuleData;
use Domain\Rules\Enums\RuleStatus;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Changes a rule; what is left out stays.')]
final class UpdateRuleTool extends CommandTool
{
    protected string $name = 'rules_update';

    /**
     * The arguments the tool takes.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'rule' => $schema->string()->description('The id of the rule.')->required(),
            'text' => $schema->string()->description('The instruction, in plain words.'),
            'status' => $schema->string()->enum(RuleStatus::class)->description('The new status.'),
        ];
    }

    /**
     * Builds the command that updates the rule.
     */
    protected function commandFor(Request $request, Actor $actor): Command
    {
        $changes = $request->only(['text', 'status']);
        $data = UpdateRuleData::validateAndCreate($changes);

        return new UpdateRuleCommand($actor->getKey(), $request->string('rule')->toString(), $data);
    }
}
