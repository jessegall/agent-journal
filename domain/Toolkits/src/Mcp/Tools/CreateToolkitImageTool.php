<?php

declare(strict_types=1);

namespace Domain\Toolkits\Mcp\Tools;

use App\Mcp\Attributes\RequiresSkill;
use App\Mcp\CommandTool;
use Domain\Toolkits\Commands\CreateToolkitImage\CreateToolkitImageCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[RequiresSkill('toolkits')]
#[Name('toolkit_images_create')]
#[Description('toolkits.mcp.tools.images_create.description')]
final class CreateToolkitImageTool extends CommandTool
{
    protected string $command = CreateToolkitImageCommand::class;

    /**
     * The arguments of the tool.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'name' => $schema->string()->description(__('toolkits.mcp.tools.images_create.name'))->required(),
            'toolkits' => $schema->array()
                ->items($schema->string())
                ->description(__('toolkits.mcp.tools.images_create.toolkits')),
        ];
    }
}
