<?php

declare(strict_types=1);

namespace Domain\Toolkits\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Mcp\Attributes\RequiresSkill;
use App\Mcp\CommandTool;
use Domain\Toolkits\Commands\DeleteToolkitImage\DeleteToolkitImageCommand;
use Domain\Toolkits\Models\ToolkitImage;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[RequiresSkill('toolkits')]
#[Name('toolkit_images_delete')]
#[Policy(ToolkitImage::class, Authorize::Delete)]
#[Description('toolkits.mcp.tools.images_delete.description')]
final class DeleteToolkitImageTool extends CommandTool
{
    protected string $command = DeleteToolkitImageCommand::class;

    /**
     * The arguments of the tool.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return ['image' => $schema->string()->description(__('toolkits.mcp.tools.images_delete.image'))->required()];
    }
}
