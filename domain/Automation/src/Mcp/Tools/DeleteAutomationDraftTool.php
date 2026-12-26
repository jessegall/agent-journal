<?php

declare(strict_types=1);

namespace Domain\Automation\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Command;
use App\Mcp\Attributes\RequiresSkill;
use Domain\Automation\Commands\DeleteAutomationDraft\DeleteAutomationDraftCommand;
use Domain\Automation\Mcp\DraftCommandTool;
use Domain\Automation\Models\AutomationDraft;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

/**
 * Deletes a draft.
 */
#[RequiresSkill('automations')]
#[Name('automation_drafts_delete')]
#[Policy(AutomationDraft::class, Authorize::Delete)]
#[Description('automation.mcp.tools.draft_delete.description')]
final class DeleteAutomationDraftTool extends DraftCommandTool
{
    protected string $command = DeleteAutomationDraftCommand::class;

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return self::target($schema);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function commandOn(AutomationDraft $draft, Request $request): Command
    {
        return new DeleteAutomationDraftCommand($draft->id);
    }
}
