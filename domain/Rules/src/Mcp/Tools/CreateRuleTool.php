<?php

declare(strict_types=1);

namespace Domain\Rules\Mcp\Tools;

use App\Mcp\CommandTool;
use Domain\Rules\Commands\CreateRule\CreateRuleCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Override;

#[Description('rules.mcp.tools.create.description')]
final class CreateRuleTool extends CommandTool
{
    protected string $name = 'rules_create';

    protected string $command = CreateRuleCommand::class;

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'text' => $schema->string()->description(__('rules.mcp.tools.create.text.description'))->required(),
        ];
    }
}
