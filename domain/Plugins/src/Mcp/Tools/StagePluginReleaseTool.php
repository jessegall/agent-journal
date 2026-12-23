<?php

declare(strict_types=1);

namespace Domain\Plugins\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Mcp\CommandTool;
use Domain\Plugins\Commands\StagePluginRelease\StagePluginReleaseCommand;
use Domain\Plugins\Data\PluginReleasePreviewData;
use Domain\Plugins\Enums\PluginSourceType;
use Domain\Plugins\Models\Plugin;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('plugin_releases_create')]
#[Description('plugins.mcp.tools.stage_release.description')]
#[Policy(Plugin::class, Authorize::Create)]
final class StagePluginReleaseTool extends CommandTool
{
    protected string $command = StagePluginReleaseCommand::class;

    /**
     * The source of the release.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'source' => $schema->string()->enum(PluginSourceType::class)
                ->description(__('plugins.mcp.tools.stage_release.source.description'))->required(),
            'location' => $schema->string()->description(__('plugins.mcp.tools.stage_release.location.description'))
                ->required(),
            'revision' => $schema->string()->description(__('plugins.mcp.tools.stage_release.revision.description')),
            'commit' => $schema->string()->description(__('plugins.mcp.tools.stage_release.commit.description')),
        ];
    }

    /**
     * The preview of the staged release, to review before approving it.
     */
    #[Override]
    protected function outputOf(mixed $result): PluginReleasePreviewData
    {
        return PluginReleasePreviewData::from($result);
    }
}
