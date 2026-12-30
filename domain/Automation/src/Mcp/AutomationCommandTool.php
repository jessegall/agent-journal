<?php

declare(strict_types=1);

namespace Domain\Automation\Mcp;

use App\Engine\Bus\Command;
use App\Engine\Options\Option;
use App\Mcp\CommandTool;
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
    public function __construct(protected readonly AutomationToolAccess $access) {}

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

        $this->assertMayChange($automation, $command);

        return $this->commandIn($automation, $command);
    }

    /**
     * Refuses a change the version the tool sees does not allow, before the command looks again.
     */
    protected function assertMayChange(Automation $automation, Command&ChangesAutomation $command): void {}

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
}
