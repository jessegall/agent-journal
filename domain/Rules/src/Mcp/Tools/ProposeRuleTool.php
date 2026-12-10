<?php

declare(strict_types=1);

namespace Domain\Rules\Mcp\Tools;

use App\Bus\Attributes\DispatchesCommand;
use App\Mcp\Concerns\CreatesInSelectedProject;
use App\Mcp\Data\ToolResult;
use App\Mcp\Support\ToolArgumentSet;
use App\Mcp\Tools\JournalWriteTool;
use App\Projects\Contracts\ProjectDestination;
use Domain\Rules\Commands\ProposeRule\ProposeRuleCommand;
use Domain\Rules\Enums\RuleStatus;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use PhpOption\Option;

/**
 * @deprecated
 */
#[IsIdempotent]
#[IsDestructive(false)]
#[Name('rules_propose')]
#[DispatchesCommand(ProposeRuleCommand::class)]
#[Description('Propose a new or replacement rule for the journal owner to review.')]
final class ProposeRuleTool extends JournalWriteTool
{
    use CreatesInSelectedProject;

    public function __construct(private readonly ProjectDestination $destination) {}

    protected function writeSchema(JsonSchema $schema): array
    {
        return [
            'text' => $schema->string()->max(2000)->required(),
            'reason' => $schema->string()->max(2000)->required(),
            'replaces_rule_id' => $this->optionalRecordIdArgument($schema),
        ];
    }

    protected function command(ToolArgumentSet $arguments): ProposeRuleCommand
    {
        $text = $arguments->text('text');
        $reason = $arguments->text('reason');

        $projectId = $this->selectedProject();
        $replacesRuleId = $arguments->optionalUlid('replaces_rule_id');

        return new ProposeRuleCommand(
            text: $text,
            reason: $reason,
            projectId: $projectId,
            replacesRuleId: $replacesRuleId,
        );
    }

    /**
     * @param  Option<mixed>  $replied
     */
    protected function present(Option $replied): ToolResult
    {
        $ruleId = $replied->get();

        return ToolResult::succeeded(['rule_id' => $ruleId, 'state' => RuleStatus::Proposed->value]);
    }

    /**
     * The calling agent's project, which the proposed rule belongs to.
     */
}
