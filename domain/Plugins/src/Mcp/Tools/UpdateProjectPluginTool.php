<?php

declare(strict_types=1);

namespace Domain\Plugins\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Mcp\CommandTool;
use Domain\Plugins\Commands\UpdateProjectPlugin\UpdateProjectPluginCommand;
use Domain\Plugins\Models\ProjectPlugin;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('project_plugins_update')]
#[Description('plugins.mcp.tools.update.description')]
#[Policy(ProjectPlugin::class, Authorize::Update)]
final class UpdateProjectPluginTool extends CommandTool
{
    protected string $command = UpdateProjectPluginCommand::class;

    /**
     * The project's choice, the reviewed release, its digest and the revision the comparison was read on.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'plugin' => $schema->string()->description(__('plugins.mcp.tools.update.plugin.description'))->required(),
            'projectPlugin' => $schema->string()
                ->description(__('plugins.mcp.tools.update.project_plugin.description'))->required(),
            'release' => $schema->string()->description(__('plugins.mcp.tools.update.release.description'))->required(),
            'reviewedDigest' => $schema->string()
                ->description(__('plugins.mcp.tools.update.reviewed_digest.description'))->required(),
            'seenRevision' => $schema->integer()
                ->description(__('plugins.mcp.tools.update.seen_revision.description'))->required(),
        ];
    }
}
