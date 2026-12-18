<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Mcp\Tools;

use App\Engine\Drivers\DriverRegistry;
use App\Mcp\CommandTool;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Override;

#[Description('agents.mcp.tools.create.description')]
final class CreateAgentTool extends CommandTool
{
    protected string $name = 'agents_create';

    protected string $command = CreateAgentCommand::class;

    public function __construct(private readonly DriverRegistry $drivers) {}

    /**
     * The arguments of the tool.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'participant' => $schema->string()
                ->description(__('agents.mcp.tools.create.participant.description'))
                ->required(),
            'name' => $schema->string()->description(__('agents.mcp.tools.create.name.description'))->required(),
            'account' => $schema->string()->description(__('agents.mcp.tools.create.account.description'))->required(),
            'driver' => $schema->string()
                ->enum($this->drivers->keys())
                ->description(__('agents.mcp.tools.create.driver.description'))
                ->required(),
            'model' => $schema->string()->description(__('agents.mcp.tools.create.model.description'))->required(),
            'effort' => $schema->string()->description(__('agents.mcp.tools.create.effort.description'))->required(),
        ];
    }
}
