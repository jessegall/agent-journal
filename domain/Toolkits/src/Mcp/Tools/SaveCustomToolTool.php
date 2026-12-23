<?php

declare(strict_types=1);

namespace Domain\Toolkits\Mcp\Tools;

use App\Mcp\CommandTool;
use Domain\Toolkits\Commands\SaveCustomTool\SaveCustomToolCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('toolkit_images_add_tool')]
#[Description('toolkits.mcp.tools.images_add_tool.description')]
final class SaveCustomToolTool extends CommandTool
{
    protected string $command = SaveCustomToolCommand::class;

    /**
     * The arguments of the tool.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'image' => $schema->string()->description(__('toolkits.mcp.tools.images_add_tool.image'))->required(),
            'name' => $schema->string()->description(__('toolkits.mcp.tools.images_add_tool.name'))->required(),
            'lines' => $schema->string()->description(__('toolkits.mcp.tools.images_add_tool.lines'))->required(),
            'check' => $schema->string()->description(__('toolkits.mcp.tools.images_add_tool.check'))->required(),
            'toolkit' => $schema->string()->description(__('toolkits.mcp.tools.images_add_tool.toolkit')),
        ];
    }
}
