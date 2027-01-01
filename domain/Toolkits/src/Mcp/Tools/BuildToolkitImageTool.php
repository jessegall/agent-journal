<?php

declare(strict_types=1);

namespace Domain\Toolkits\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Mcp\Attributes\RequiresSkill;
use App\Mcp\Attributes\UseWords;
use App\Mcp\CommandTool;
use Domain\Toolkits\Commands\BuildToolkitImage\BuildToolkitImageCommand;
use Domain\Toolkits\Enums\ImageStatus;
use Domain\Toolkits\Models\ToolkitImage;
use Domain\Toolkits\Resources\ToolkitImageResource;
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

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function noteOf(mixed $output): Option
    {
        if (! $output instanceof ToolkitImageResource) {
            return new None();
        }

        if (array_key_exists('isBuildAwaited', $output->getAdditionalData())) {
            return new Some(__('toolkits.mcp.tools.images_build.waiting'));
        }

        if ($output->status->is(ImageStatus::Ready)) {
            return new Some(__('toolkits.mcp.tools.images_build.ready'));
        }

        return new None();
    }
}
