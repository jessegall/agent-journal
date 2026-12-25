<?php

declare(strict_types=1);

namespace Domain\Plugins\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Mcp\CommandTool;
use Domain\Plugins\Commands\ChangeProjectPluginAccess\ChangeProjectPluginAccessCommand;
use Domain\Plugins\Models\Plugin;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('project_plugin_access_update')]
#[Description('plugins.mcp.tools.update_access.description')]
#[Policy(Plugin::class, Authorize::Update)]
final class UpdateProjectPluginAccessTool extends CommandTool
{
    protected string $command = ChangeProjectPluginAccessCommand::class;

    /**
     * The project's choice, whether its owner may update it, and the revision seen.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'plugin' => $schema->string()->description(__('plugins.mcp.tools.update_access.plugin.description'))
                ->required(),
            'projectPlugin' => $schema->string()
                ->description(__('plugins.mcp.tools.update_access.project_plugin.description'))->required(),
            'managersMayUpdate' => $schema->boolean()
                ->description(__('plugins.mcp.tools.update_access.managers_may_update.description'))->required(),
            'seenRevision' => $schema->integer()
                ->description(__('plugins.mcp.tools.update_access.seen_revision.description'))->required(),
        ];
    }
}
