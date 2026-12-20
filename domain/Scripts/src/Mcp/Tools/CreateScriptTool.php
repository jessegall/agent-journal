<?php

declare(strict_types=1);

namespace Domain\Scripts\Mcp\Tools;

use App\Mcp\CommandTool;
use Domain\Scripts\Commands\CreateScript\CreateScriptCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('scripts_create')]
#[Description('scripts.mcp.tools.create.description')]
final class CreateScriptTool extends CommandTool
{
    protected string $command = CreateScriptCommand::class;

    /**
     * The input the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'name' => $schema->string()->description(__('scripts.mcp.tools.create.name.description'))->required(),
            'source' => $schema->string()->description(__('scripts.mcp.tools.create.source.description'))->required(),
        ];
    }
}
