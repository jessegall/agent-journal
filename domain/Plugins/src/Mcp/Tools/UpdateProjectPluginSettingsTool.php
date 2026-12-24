<?php

declare(strict_types=1);

namespace Domain\Plugins\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Mcp\CommandTool;
use Domain\Plugins\Commands\UpdateProjectPluginSettings\UpdateProjectPluginSettingsCommand;
use Domain\Plugins\Enums\CheckRuns;
use Domain\Plugins\Enums\WholeChecks;
use Domain\Plugins\Models\ProjectPlugin;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('project_plugin_settings_update')]
#[Description('plugins.mcp.tools.update_settings.description')]
#[Policy(ProjectPlugin::class, Authorize::Update)]
final class UpdateProjectPluginSettingsTool extends CommandTool
{
    protected string $command = UpdateProjectPluginSettingsCommand::class;

    /**
     * The project's choice, its settings and the revision they were read on.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'plugin' => $schema->string()->description(__('plugins.mcp.tools.update_settings.plugin.description'))
                ->required(),
            'projectPlugin' => $schema->string()
                ->description(__('plugins.mcp.tools.update_settings.project_plugin.description'))->required(),
            'settings' => $schema->object()
                ->description(__('plugins.mcp.tools.update_settings.settings.description'))->required(),
            'eligiblePaths' => $schema->array()->items($schema->string())
                ->description(__('plugins.mcp.tools.update_settings.eligible_paths.description'))->required(),
            'checkRuns' => $schema->string()->enum(CheckRuns::class)
                ->description(__('plugins.mcp.tools.update_settings.check_runs.description'))->required(),
            'wholeChecks' => $schema->string()->enum(WholeChecks::class)
                ->description(__('plugins.mcp.tools.update_settings.whole_checks.description')),
            'seenRevision' => $schema->integer()
                ->description(__('plugins.mcp.tools.update_settings.seen_revision.description'))->required(),
        ];
    }
}
