<?php

declare(strict_types=1);

namespace Domain\Automation\Mcp;

use App\Engine\Bus\Command;
use App\Engine\Options\Option;
use App\Mcp\CommandTool;
use Domain\Automation\Commands\DeleteAutomation\DeleteAutomationCommand;
use Domain\Automation\Commands\RunAutomationNow\RunAutomationNowCommand;
use Domain\Automation\Commands\SwitchAutomation\SwitchAutomationCommand;
use Domain\Automation\Commands\UpdateAutomation\UpdateAutomationCommand;
use Domain\Automation\Models\Automation;
use Laravel\Mcp\Request;
use LogicException;
use Override;

/**
 * Checks the verified home and action before changing an existing automation through a tool.
 */
abstract class AutomationCommandTool extends CommandTool
{
    public function __construct(private readonly AutomationToolAccess $access) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function commandFor(Request $request): Command
    {
        AutomationToolFields::assertArguments($request, $this->schema(...));

        $request->validate(['version' => ['required', 'integer:strict', 'min:1']]);

        $home = $this->access->home(Option::fromValue($request->string('chat')->toString()));
        $command = parent::commandFor($request);

        if (! $command instanceof UpdateAutomationCommand
            && ! $command instanceof SwitchAutomationCommand
            && ! $command instanceof RunAutomationNowCommand
            && ! $command instanceof DeleteAutomationCommand) {
            throw new LogicException('Expected a command on an existing automation.');
        }

        $automation = $this->access->automationIn($home, $command->automationId);

        match (true) {
            $command instanceof SwitchAutomationCommand => $this->checkSwitch($automation, $command),
            $command instanceof RunAutomationNowCommand => $this->checkRun($automation, $command),
            default => null,
        };

        return $command;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function outputOf(mixed $result): mixed
    {
        return parent::outputOf($this->access->safeResult($result));
    }

    /**
     * Checks what will happen when the tool turns the automation on.
     */
    private function checkSwitch(Automation $automation, SwitchAutomationCommand $command): void
    {
        $automation->assertVersion($command->data->version);

        if ($command->data->isOn) {
            $this->access->assertMayStart($automation);
        }
    }

    /**
     * Checks the action in the version the tool can observe before admission locks it.
     */
    private function checkRun(Automation $automation, RunAutomationNowCommand $command): void
    {
        $version = $command->version->get();

        if ($version > $automation->version) {
            $automation->assertVersion($version);
        }

        $this->access->assertMayStart($automation);
    }
}
