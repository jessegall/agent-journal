<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Mcp\Tools;

use App\Engine\Bus\Command;
use App\Engine\Drivers\Contracts\DriverRegistry;
use App\Engine\Drivers\Exceptions\DriverStartRefused;
use App\Mcp\CommandTool;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('agents_create')]
#[Description('agents.mcp.tools.create.description')]
final class CreateAgentTool extends CommandTool
{
    protected string $command = CreateAgentCommand::class;

    public function __construct(private readonly DriverRegistry $drivers) {}

    /**
     * The arguments of the tool.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'name' => $schema->string()->description(__('agents.mcp.tools.create.name.description'))->required(),
            'account' => $schema->string()->description(__('agents.mcp.tools.create.account.description'))->required(),
            'driver' => $schema->string()
                ->enum($this->drivers->containerKeys())
                ->description(__('agents.mcp.tools.create.driver.description'))
                ->required(),
            'model' => $schema->string()->description(__('agents.mcp.tools.create.model.description'))->required(),
            'effort' => $schema->string()->description(__('agents.mcp.tools.create.effort.description'))->required(),
        ];
    }

    /**
     * The command, refused for a driver the tool does not offer.
     */
    #[Override]
    protected function commandFor(Request $request): Command
    {
        if (! in_array($request->string('driver')->toString(), $this->drivers->containerKeys(), true)) {
            throw DriverStartRefused::notLaunchable();
        }

        return parent::commandFor($request);
    }
}
