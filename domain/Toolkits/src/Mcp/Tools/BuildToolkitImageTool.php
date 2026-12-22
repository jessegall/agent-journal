<?php

declare(strict_types=1);

namespace Domain\Toolkits\Mcp\Tools;

use App\Mcp\Attributes\UseWords;
use App\Mcp\CommandTool;
use Domain\Toolkits\Commands\BuildToolkitImage\BuildToolkitImageCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('toolkit_images_build')]
#[Description('toolkits.mcp.tools.images_build.description')]
#[UseWords('toolkits.mcp.tools.images_build.done')]
final class BuildToolkitImageTool extends CommandTool
{
    protected string $command = BuildToolkitImageCommand::class;

    /**
     * The arguments of the tool.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'image' => $schema->string()->description(__('toolkits.mcp.tools.images_build.image'))->required(),
        ];
    }
}
