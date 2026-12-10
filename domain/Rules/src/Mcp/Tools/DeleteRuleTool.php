<?php

declare(strict_types=1);

namespace Domain\Rules\Mcp\Tools;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Command;
use App\Mcp\CommandTool;
use Domain\Rules\Commands\DeleteRule\DeleteRuleCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Deletes a rule.')]
final class DeleteRuleTool extends CommandTool
{
    protected string $name = 'rules_delete';

    /**
     * The arguments the tool takes.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'rule' => $schema->string()->description('The id of the rule.')->required(),
        ];
    }

    /**
     * Builds the command that deletes the rule.
     */
    protected function commandFor(Request $request, Actor $actor): Command
    {
        return new DeleteRuleCommand($actor->getKey(), $request->string('rule')->toString());
    }
}
