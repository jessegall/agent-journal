<?php

declare(strict_types=1);

namespace Domain\Automation\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Command;
use App\Mcp\Attributes\RequiresSkill;
use App\Mcp\Attributes\UseWords;
use Domain\Automation\Commands\RunAutomationDraft\RunAutomationDraftCommand;
use Domain\Automation\Data\CreateAutomationData;
use Domain\Automation\Data\RunNowData;
use Domain\Automation\Mcp\DraftCommandTool;
use Domain\Automation\Models\AutomationDraft;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

/**
 * Runs a complete draft of the agent once.
 */
#[RequiresSkill('automations')]
#[Name('automation_drafts_run')]
#[UseWords('automation.mcp.tools.draft_run.done')]
#[Policy(AutomationDraft::class, Authorize::Update)]
#[Description('automation.mcp.tools.draft_run.description')]
final class RunAutomationDraftTool extends DraftCommandTool
{
    protected string $command = RunAutomationDraftCommand::class;

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            ...self::versionedTarget($schema),
            'requestKey' => $schema->string()
                ->max(CreateAutomationData::REQUEST_KEY_LIMIT)
                ->description(__('automation.mcp.request_key'))
                ->required(),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function commandOn(AutomationDraft $draft, Request $request): Command
    {
        $data = RunNowData::new($request->string('requestKey')->toString());

        return new RunAutomationDraftCommand($draft->id, $request->integer('version'), $data);
    }
}
