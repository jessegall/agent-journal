<?php

declare(strict_types=1);

namespace Domain\Automation\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Command;
use App\Mcp\Attributes\RequiresSkill;
use App\Mcp\Attributes\UseWords;
use Domain\Automation\Commands\RunAutomationNow\RunAutomationNowCommand;
use Domain\Automation\Commands\RunCheck\RunCheckCommand;
use Domain\Automation\Contracts\ChangesAutomation;
use Domain\Automation\Data\CreateAutomationData;
use Domain\Automation\Mcp\AutomationCommandTool;
use Domain\Automation\Mcp\AutomationToolSchema;
use Domain\Automation\Models\Automation;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

/**
 * Runs an automation in the verified home immediately.
 */
#[Name('automations_run')]
#[RequiresSkill('automations')]
#[UseWords('automation.mcp.tools.run.done')]
#[Policy(Automation::class, Authorize::Update)]
#[Description('automation.mcp.tools.run.description')]
final class RunAutomationTool extends AutomationCommandTool
{
    protected string $command = RunAutomationNowCommand::class;

    #[Override]
    protected function assertMayChange(Automation $automation, Command&ChangesAutomation $command): void
    {
        if (! $command instanceof RunAutomationNowCommand) {
            return;
        }

        $version = $command->version->get();

        if ($version > $automation->version) {
            $automation->assertVersion($version);
        }

        $this->access->assertMayStart($automation);
    }

    #[Override]
    protected function commandIn(Automation $automation, Command&ChangesAutomation $command): Command
    {
        if (! $command instanceof RunAutomationNowCommand || ! $automation->trigger->isCheck()) {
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
            ...AutomationToolSchema::versionedTarget($schema),
            'requestKey' => $schema->string()
                ->max(CreateAutomationData::REQUEST_KEY_LIMIT)
                ->description(__('automation.mcp.request_key'))
                ->required(),
        ];
    }
}
