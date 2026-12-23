<?php

declare(strict_types=1);

namespace Domain\Plugins\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Mcp\Attributes\UseWords;
use App\Mcp\CommandTool;
use Domain\Plugins\Commands\ApprovePluginRelease\ApprovePluginReleaseCommand;
use Domain\Plugins\Data\PluginReleasePreviewData;
use Domain\Plugins\Models\Plugin;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('plugin_releases_approve')]
#[UseWords('plugins.mcp.tools.approve_release.done')]
#[Description('plugins.mcp.tools.approve_release.description')]
#[Policy(Plugin::class, Authorize::Update)]
final class ApprovePluginReleaseTool extends CommandTool
{
    protected string $command = ApprovePluginReleaseCommand::class;

    /**
     * The release and the digest the owner reviewed.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'plugin' => $schema->string()->description(__('plugins.mcp.tools.approve_release.plugin.description'))
                ->required(),
            'release' => $schema->string()->description(__('plugins.mcp.tools.approve_release.release.description'))
                ->required(),
            'reviewedDigest' => $schema->string()
                ->description(__('plugins.mcp.tools.approve_release.reviewed_digest.description'))->required(),
        ];
    }

    /**
     * The preview of the approved release.
     */
    #[Override]
    protected function outputOf(mixed $result): PluginReleasePreviewData
    {
        return PluginReleasePreviewData::from($result);
    }
}
