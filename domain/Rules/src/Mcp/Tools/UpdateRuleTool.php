<?php

declare(strict_types=1);

namespace Domain\Rules\Mcp\Tools;

use App\Mcp\CommandTool;
use Domain\Rules\Commands\UpdateRule\UpdateRuleCommand;
use Domain\Rules\Enums\RuleStatus;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Override;

#[Description('Changes a rule; what is left out stays.')]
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
            'rule' => $schema->string()->description('The id of the rule.')->required(),
            'text' => $schema->string()->description('The instruction, in plain words.'),
            'status' => $schema->string()->enum(RuleStatus::class)->description('The new status.'),
        ];
    }
}
