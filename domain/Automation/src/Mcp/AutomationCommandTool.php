<?php

declare(strict_types=1);

namespace Domain\Automation\Mcp;

use App\Engine\Bus\Command;
use App\Mcp\CommandTool;
use Domain\Automation\Commands\DeleteAutomation\DeleteAutomationCommand;
use Domain\Automation\Commands\RunAutomationNow\RunAutomationNowCommand;
use Domain\Automation\Commands\SwitchAutomation\SwitchAutomationCommand;
use Domain\Automation\Commands\UpdateAutomation\UpdateAutomationCommand;
use Domain\Automation\Exceptions\AutomationRefused;
use Domain\Automation\Models\Automation;
use Laravel\Mcp\Request;
use LogicException;
use Override;

/** Checks the verified home and action before changing an existing automation through a tool. */
abstract class AutomationCommandTool extends CommandTool
{
    public function __construct(private readonly AutomationToolAccess $access) {}

    #[Override]
    protected function commandFor(Request $request): Command
    {
        AutomationToolFields::assertArguments($request, $this->schema(...));
        $request->validate(['version' => ['required', 'integer:strict', 'min:1']]);
        $home = $this->access->home();
        $command = parent::commandFor($request);

        if (! $command instanceof UpdateAutomationCommand
            && ! $command instanceof SwitchAutomationCommand
            && ! $command instanceof RunAutomationNowCommand
            && ! $command instanceof DeleteAutomationCommand) {
            throw new LogicException('Expected a command on an existing automation.');
        }

        $automation = $this->access->automationIn($home, $command->automationId);

        match (true) {
            $command instanceof UpdateAutomationCommand => $this->access->assertActsInHome($command->data->action->key),
            $command instanceof SwitchAutomationCommand => $this->checkSwitch($automation, $command),
            $command instanceof RunAutomationNowCommand => $this->checkRun($automation, $command),
            default => null,
        };

        return $command;
    }

    /** Checks what will happen when the tool turns the automation on. */
    private function checkSwitch(Automation $automation, SwitchAutomationCommand $command): void
    {
        $automation->assertVersion($command->data->version);

        if ($command->data->isOn) {
            $this->access->assertActsInHome($automation->action->key);
        }
    }

    /** Checks the action in the version the tool can observe before admission locks it. */
    private function checkRun(Automation $automation, RunAutomationNowCommand $command): void
    {
        if ($command->version->get() > $automation->version) {
            throw AutomationRefused::changedMeanwhile($automation->title);
        }

        $this->access->assertActsInHome($automation->action->key);
    }
}
