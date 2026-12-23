<?php

declare(strict_types=1);

namespace Domain\Automation\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Mcp\Attributes\UseWords;
use Domain\Automation\Commands\RunAutomationNow\RunAutomationNowCommand;
use Domain\Automation\Mcp\AutomationCommandTool;
use Domain\Automation\Mcp\AutomationToolFields;
use Domain\Automation\Models\Automation;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

/** Runs an automation in the verified home immediately. */
#[Name('automations_run')]
#[UseWords('automation.mcp.tools.run.done')]
#[Description('automation.mcp.tools.run.description')]
#[Policy(Automation::class, Authorize::Update)]
final class RunAutomationTool extends AutomationCommandTool
{
    protected string $command = RunAutomationNowCommand::class;

    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            ...AutomationToolFields::versionedTarget($schema),
            'requestKey' => $schema->string()->max(100)->description(__('automation.mcp.request_key'))->required(),
        ];
    }
}
