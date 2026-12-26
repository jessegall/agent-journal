<?php

declare(strict_types=1);

namespace Domain\Automation\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Command;
use App\Mcp\Attributes\RequiresSkill;
use Domain\Automation\Commands\ChangeAutomationDraft\ChangeAutomationDraftCommand;
use Domain\Automation\Data\ChangeAutomationDraftData;
use Domain\Automation\Mcp\DraftCommandTool;
use Domain\Automation\Mcp\DraftToolSchema;
use Domain\Automation\Models\AutomationDraft;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

/**
 * Fills in, changes or forgets fields of a draft, and leaves the others as they are.
 */
#[RequiresSkill('automations')]
#[Name('automation_drafts_update')]
#[Policy(AutomationDraft::class, Authorize::Update)]
#[Description('automation.mcp.tools.draft_update.description')]
final class UpdateAutomationDraftTool extends DraftCommandTool
{
    protected string $command = ChangeAutomationDraftCommand::class;

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [...self::target($schema), ...$this->fields->schema($schema)];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function commandOn(AutomationDraft $draft, Request $request): Command
    {
        $change = array_intersect_key($request->all(), array_flip(DraftToolSchema::NAMES));

        return new ChangeAutomationDraftCommand($draft->id, ChangeAutomationDraftData::new($change));
    }
}
