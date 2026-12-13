<?php

declare(strict_types=1);

namespace Domain\Rules\Mcp\Tools;

use App\Mcp\CommandTool;
use Domain\Rules\Commands\UpdateRule\UpdateRuleCommand;
use Domain\Rules\Enums\RuleStatus;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Override;

#[Description('rules.mcp.tools.update.description')]
final class UpdateRuleTool extends CommandTool
{
    protected string $name = 'rules_update';

    protected string $command = UpdateRuleCommand::class;

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'rule' => $schema->string()->description(__('rules.mcp.tools.update.rule.description'))->required(),
            'text' => $schema->string()->description(__('rules.mcp.tools.update.text.description')),
            'status' => $schema->string()->enum(RuleStatus::class)->description(__('rules.mcp.tools.update.status.description')),
        ];
    }
}
