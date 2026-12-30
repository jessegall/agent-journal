<?php

declare(strict_types=1);

namespace Domain\Automation\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Command;
use App\Mcp\Attributes\RequiresSkill;
use App\Mcp\Attributes\UseWords;
use Domain\Automation\Commands\SwitchAutomation\SwitchAutomationCommand;
use Domain\Automation\Contracts\ChangesAutomation;
use Domain\Automation\Mcp\AutomationCommandTool;
use Domain\Automation\Mcp\AutomationToolSchema;
use Domain\Automation\Models\Automation;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

/**
 * Turns an automation in the verified home on or off.
 */
#[Name('automations_switch')]
#[RequiresSkill('automations')]
#[UseWords('automation.mcp.tools.switch.done')]
#[Policy(Automation::class, Authorize::Update)]
#[Description('automation.mcp.tools.switch.description')]
final class SwitchAutomationTool extends AutomationCommandTool
{
    protected string $command = SwitchAutomationCommand::class;

    #[Override]
    protected function assertMayChange(Automation $automation, Command&ChangesAutomation $command): void
    {
        if (! $command instanceof SwitchAutomationCommand) {
            return;
        }

        $automation->assertVersion($command->data->version);

        if ($command->data->isOn) {
            $this->access->assertMayStart($automation);
        }
    }

    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            ...AutomationToolSchema::versionedTarget($schema),
            'isOn' => $schema->boolean()->description(__('automation.mcp.switch_on'))->required(),
        ];
    }
}
