<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Shell\Commands\UpdateProcess\UpdateProcessCommand;
use App\Engine\Shell\Enums\ProcessType;
use App\Engine\Shell\Models\Process;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('processes_update')]
#[Description('core.mcp.tools.update_process.description')]
#[Policy(Process::class, Authorize::Update)]
final class UpdateProcessTool extends ProcessCommandTool
{
    protected string $command = UpdateProcessCommand::class;

    /**
     * The arguments of the tool.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'process' => $schema->anyOf([$schema->integer()->min(1), $schema->string()])
                ->description(__('core.mcp.tools.update_process.process.description'))
                ->required(),
            'type' => $schema->string()
                ->enum(ProcessType::class)
                ->description(__('core.mcp.tools.start_process.type.description'))
                ->required(),
        ];
    }
}
