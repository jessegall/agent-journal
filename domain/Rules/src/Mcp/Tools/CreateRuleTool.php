<?php

declare(strict_types=1);

namespace Domain\Rules\Mcp\Tools;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Command;
use App\Mcp\CommandTool;
use Domain\Rules\Commands\CreateRule\CreateRuleCommand;
use Domain\Rules\Data\CreateRuleData;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Creates a rule with the next rule number.')]
final class CreateRuleTool extends CommandTool
{
    protected string $name = 'rules_create';

    /**
     * The arguments the tool takes.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'text' => $schema->string()->description('The instruction, in plain words.')->required(),
        ];
    }

    /**
     * Builds the command that creates the rule.
     */
    protected function commandFor(Request $request, Actor $actor): Command
    {
        $text = $request->string('text')->toString();
        $data = CreateRuleData::validateAndCreate(['text' => $text]);

        return new CreateRuleCommand($actor->getKey(), $data);
    }
}
