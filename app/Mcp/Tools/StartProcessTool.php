<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Engine\Shell\Commands\CreateBackgroundProcess\CreateBackgroundProcessCommand;
use App\Mcp\CommandTool;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('processes_start')]
#[Description('core.mcp.tools.start_process.description')]
final class StartProcessTool extends CommandTool
{
    protected string $command = CreateBackgroundProcessCommand::class;

    /**
     * The arguments of the tool.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'name' => $schema->string()->description(__('core.mcp.tools.start_process.name.description'))->required(),
            'command' => $schema->string()
                ->description(__('core.mcp.tools.start_process.command.description'))
                ->required(),
        ];
    }
}
