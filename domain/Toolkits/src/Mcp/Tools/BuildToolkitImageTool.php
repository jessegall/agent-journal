<?php

declare(strict_types=1);

namespace Domain\Toolkits\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Mcp\Attributes\RequiresSkill;
use App\Mcp\Attributes\UseWords;
use App\Mcp\CommandTool;
use Domain\Toolkits\Commands\BuildToolkitImage\BuildToolkitImageCommand;
use Domain\Toolkits\Models\ToolkitImage;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[RequiresSkill('toolkits')]
#[Name('toolkit_images_build')]
#[Policy(ToolkitImage::class, Authorize::Read)]
#[UseWords('toolkits.mcp.tools.images_build.done')]
#[Description('toolkits.mcp.tools.images_build.description')]
final class BuildToolkitImageTool extends CommandTool
{
    protected string $command = BuildToolkitImageCommand::class;

    /**
     * The arguments of the tool.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return ['image' => $schema->string()->description(__('toolkits.mcp.tools.images_build.image'))->required()];
    }
}
