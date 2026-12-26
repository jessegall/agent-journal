<?php

declare(strict_types=1);

namespace Domain\Toolkits\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Mcp\Attributes\RequiresSkill;
use App\Mcp\CommandTool;
use Domain\Toolkits\Commands\UpdateToolkitImage\UpdateToolkitImageCommand;
use Domain\Toolkits\Models\ToolkitImage;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[RequiresSkill('toolkits')]
#[Name('toolkit_images_update')]
#[Policy(ToolkitImage::class, Authorize::Update)]
#[Description('toolkits.mcp.tools.images_update.description')]
final class UpdateToolkitImageTool extends CommandTool
{
    protected string $command = UpdateToolkitImageCommand::class;

    /**
     * The arguments of the tool.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'image' => $schema->string()->description(__('toolkits.mcp.tools.images_update.image'))->required(),
            'name' => $schema->string()->description(__('toolkits.mcp.tools.images_update.name')),
            'toolkits' => $schema->array()
                ->items($schema->string())
                ->description(__('toolkits.mcp.tools.images_update.toolkits')),
        ];
    }
}
