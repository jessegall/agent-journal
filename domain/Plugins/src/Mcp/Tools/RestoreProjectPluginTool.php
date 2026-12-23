<?php

declare(strict_types=1);

namespace Domain\Plugins\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Mcp\CommandTool;
use Domain\Plugins\Commands\RestoreProjectPlugin\RestoreProjectPluginCommand;
use Domain\Plugins\Models\Plugin;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('project_plugins_restore')]
#[Description('plugins.mcp.tools.restore.description')]
#[Policy(Plugin::class, Authorize::Update)]
final class RestoreProjectPluginTool extends CommandTool
{
    protected string $command = RestoreProjectPluginCommand::class;

    /**
     * The project's choice and the revision seen.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'plugin' => $schema->string()->description(__('plugins.mcp.tools.restore.plugin.description'))->required(),
            'projectPlugin' => $schema->string()
                ->description(__('plugins.mcp.tools.restore.project_plugin.description'))->required(),
            'seenRevision' => $schema->integer()
                ->description(__('plugins.mcp.tools.restore.seen_revision.description'))->required(),
        ];
    }
}
