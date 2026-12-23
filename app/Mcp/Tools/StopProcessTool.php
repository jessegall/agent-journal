<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Engine\Shell\Commands\StopProcess\StopProcessCommand;
use App\Mcp\CommandTool;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('processes_stop')]
#[Description('core.mcp.tools.stop_process.description')]
final class StopProcessTool extends CommandTool
{
    protected string $command = StopProcessCommand::class;

    /**
     * The arguments of the tool.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'process' => $schema->anyOf([$schema->integer()->min(1), $schema->string()])
                ->description(__('core.mcp.tools.stop_process.process.description'))
                ->required(),
        ];
    }
}
