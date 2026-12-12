<?php

declare(strict_types=1);

namespace Domain\Rules\Mcp\Tools;

use App\Mcp\CommandTool;
use Domain\Rules\Commands\DeleteRule\DeleteRuleCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Override;

#[Description('Deletes a rule.')]
final class DeleteRuleTool extends CommandTool
{
    protected string $name = 'rules_delete';

    protected string $command = DeleteRuleCommand::class;

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'rule' => $schema->string()->description('The id of the rule.')->required(),
        ];
    }
}
