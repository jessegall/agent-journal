<?php

declare(strict_types=1);

namespace Domain\Scripts\Mcp\Tools;

use App\Mcp\CommandTool;
use Domain\Scripts\Commands\DeleteScript\DeleteScriptCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('scripts_delete')]
#[Description('scripts.mcp.tools.delete.description')]
final class DeleteScriptTool extends CommandTool
{
    protected string $command = DeleteScriptCommand::class;

    /**
     * The input the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'script' => $schema->string()->description(__('scripts.mcp.tools.delete.script.description'))->required(),
        ];
    }
}
