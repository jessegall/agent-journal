<?php

declare(strict_types=1);

namespace Domain\Automation\Mcp;

use App\Engine\Bus\Command;
use App\Engine\Options\Option;
use App\Mcp\CommandTool;
use Domain\Automation\Commands\RunAutomationNow\RunAutomationNowCommand;
use Domain\Automation\Commands\SwitchAutomation\SwitchAutomationCommand;
use Domain\Automation\Contracts\ChangesAutomation;
use Domain\Automation\Exceptions\CommandMismatch;
use Domain\Automation\Models\Automation;
use Laravel\Mcp\Request;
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
        AutomationToolSchema::assertArguments($request, $this->schema(...));

        $request->validate(['version' => ['required', 'integer:strict', 'min:1']]);

        $home = $this->access->home(Option::fromValue($request->string('chat')->toString()));
        $command = parent::commandFor($request);

        if (! $command instanceof ChangesAutomation) {
            throw CommandMismatch::of($command);
        }

        $automation = $this->access->automationIn($home, $command->automationId);

        match (true) {
            $command instanceof SwitchAutomationCommand => $this->checkSwitch($automation, $command),
            $command instanceof RunAutomationNowCommand => $this->checkRun($automation, $command),
            default => null,
        };

        return $this->commandIn($automation, $command);
    }

    /**
     * The command for the record already read in the verified home.
     */
    protected function commandIn(Automation $automation, Command&ChangesAutomation $command): Command
    {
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
     * Checks the action in the version the tool sees, before the command looks again.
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
