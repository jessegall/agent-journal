<?php

declare(strict_types=1);

namespace Domain\Rules\Mcp\Tools;

use App\Mcp\CommandTool;
use Domain\Rules\Commands\DeleteRule\DeleteRuleCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('rules_delete')]
#[Description('rules.mcp.tools.delete.description')]
final class DeleteRuleTool extends CommandTool
{
    protected string $command = DeleteRuleCommand::class;

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return ['rule' => $schema->string()->description(__('rules.mcp.tools.delete.rule.description'))->required()];
    }
}
