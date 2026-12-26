<?php

declare(strict_types=1);

namespace Domain\Automation\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Command;
use App\Mcp\Attributes\RequiresSkill;
use App\Mcp\Attributes\UseWords;
use Domain\Automation\Commands\TurnOnAutomationDraft\TurnOnAutomationDraftCommand;
use Domain\Automation\Mcp\DraftCommandTool;
use Domain\Automation\Models\AutomationDraft;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

/**
 * Turns a complete draft of the agent into an automation.
 */
#[RequiresSkill('automations')]
#[Name('automation_drafts_turn_on')]
#[Policy(AutomationDraft::class, Authorize::Update)]
#[UseWords('automation.mcp.tools.draft_turn_on.done')]
#[Description('automation.mcp.tools.draft_turn_on.description')]
final class TurnOnAutomationDraftTool extends DraftCommandTool
{
    protected string $command = TurnOnAutomationDraftCommand::class;

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return self::versionedTarget($schema);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function commandOn(AutomationDraft $draft, Request $request): Command
    {
        return new TurnOnAutomationDraftCommand($draft->id, $request->integer('version'));
    }
}
