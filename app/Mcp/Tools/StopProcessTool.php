<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Shell\Commands\StopProcess\StopProcessCommand;
use App\Engine\Shell\Models\Process;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('processes_stop')]
#[Description('core.mcp.tools.stop_process.description')]
#[Policy(Process::class, Authorize::Update)]
final class StopProcessTool extends ProcessCommandTool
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
