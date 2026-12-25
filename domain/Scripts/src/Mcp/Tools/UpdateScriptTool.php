<?php

declare(strict_types=1);

namespace Domain\Scripts\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Mcp\CommandTool;
use Domain\Scripts\Commands\UpdateScript\UpdateScriptCommand;
use Domain\Scripts\Models\Script;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('scripts_update')]
#[Description('scripts.mcp.tools.update.description')]
#[Policy(Script::class, Authorize::Update)]
final class UpdateScriptTool extends CommandTool
{
    protected string $command = UpdateScriptCommand::class;

    /**
     * The input the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'script' => $schema->string()->description(__('scripts.mcp.tools.update.script.description'))->required(),
            'name' => $schema->string()->description(__('scripts.mcp.tools.update.name.description')),
            'source' => $schema->string()->description(__('scripts.mcp.tools.update.source.description')),
        ];
    }
}
