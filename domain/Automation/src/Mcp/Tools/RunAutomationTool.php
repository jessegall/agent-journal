<?php

declare(strict_types=1);

namespace Domain\Automation\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Command;
use App\Mcp\Attributes\UseWords;
use Domain\Automation\Commands\RunAutomationNow\RunAutomationNowCommand;
use Domain\Automation\Commands\RunCheck\RunCheckCommand;
use Domain\Automation\Mcp\AutomationCommandTool;
use Domain\Automation\Mcp\AutomationToolFields;
use Domain\Automation\Models\Automation;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

/** Runs an automation in the verified home immediately. */
#[Name('automations_run')]
#[UseWords('automation.mcp.tools.run.done')]
#[Policy(Automation::class, Authorize::Update)]
#[Description('automation.mcp.tools.run.description')]
final class RunAutomationTool extends AutomationCommandTool
{
    protected string $command = RunAutomationNowCommand::class;

    /**
     * The run of the action, or for a check the run of its command.
     */
    #[Override]
    protected function commandFor(Request $request): Command
    {
        $command = parent::commandFor($request);

        if (! $command instanceof RunAutomationNowCommand) {
            return $command;
        }

        $automation = Automation::query()->findOrFail($command->automationId);

        if ($automation->trigger->check()->isEmpty()) {
            return $command;
        }

        return new RunCheckCommand($automation->id, $command->version->get());
    }

    #[Override]
    protected function outputOf(mixed $result): mixed
    {
        return parent::outputOf($result ?? __('automation.mcp.tools.run.check_started'));
    }

    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            ...AutomationToolFields::versionedTarget($schema),
            'requestKey' => $schema->string()->max(100)->description(__('automation.mcp.request_key'))->required(),
        ];
    }
}
