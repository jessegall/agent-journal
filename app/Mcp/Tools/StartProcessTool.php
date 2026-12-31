<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Engine\Bus\Command;
use App\Engine\Shell\Commands\CreateBackgroundProcess\CreateBackgroundProcessCommand;
use App\Engine\Shell\Contracts\ProcessReader;
use App\Engine\Shell\Data\CreateBackgroundProcessData;
use App\Engine\Shell\Enums\ProcessType;
use App\Engine\Shell\ProcessPlaceResolver;
use App\Mcp\Attributes\AlwaysLoaded;
use App\Mcp\Attributes\RunsShellCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[AlwaysLoaded]
#[RunsShellCommand]
#[Name('processes_start')]
#[Description('core.mcp.tools.start_process.description')]
final class StartProcessTool extends ProcessCommandTool
{
    protected string $command = CreateBackgroundProcessCommand::class;

    public function __construct(ProcessReader $processes, private readonly ProcessPlaceResolver $places)
    {
        parent::__construct($processes);
    }

    /**
     * The arguments of the tool.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        $arguments = [
            'name' => $schema->string()->description(__('core.mcp.tools.start_process.name.description'))->required(),
            'command' => $schema->string()
                ->description(__('core.mcp.tools.start_process.command.description'))
                ->required(),
            'type' => $schema->string()
                ->enum(ProcessType::class)
                ->description(__('core.mcp.tools.start_process.type.description'))
                ->required(),
            'isShort' => $schema->boolean()->description(__('core.mcp.tools.start_process.is_short.description')),
            'isExternal' => $schema->boolean()
                ->description(__('core.mcp.tools.start_process.is_external.description')),
            'memoryMegabytes' => $schema->integer()->min(1)
                ->description(__('core.mcp.tools.start_process.memory_megabytes.description')),
        ];

        if ($this->places->first()->isEmpty()) {
            return $arguments;
        }

        $machine = $schema->string()->max(120)->description(__('core.mcp.tools.start_process.machine.description'));

        return [...$arguments, 'machine' => $machine];
    }

    /**
     * The command, with what the request says of the process.
     */
    #[Override]
    protected function commandFor(Request $request): Command
    {
        return new CreateBackgroundProcessCommand(CreateBackgroundProcessData::from($request));
    }
}
