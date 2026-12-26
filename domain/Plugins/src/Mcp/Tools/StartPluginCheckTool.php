<?php

declare(strict_types=1);

namespace Domain\Plugins\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Mcp\CommandTool;
use Domain\Plugins\Commands\StartPluginCheck\StartPluginCheckCommand;
use Domain\Plugins\Enums\RunReach;
use Domain\Plugins\Models\Plugin;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('plugin_checks_create')]
#[Description('plugins.mcp.tools.start_check.description')]
#[Policy(Plugin::class, Authorize::Update)]
final class StartPluginCheckTool extends CommandTool
{
    protected string $command = StartPluginCheckCommand::class;

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'plugin' => $schema->string()->description(__('plugins.mcp.tools.start_check.plugin.description'))
                ->required(),
            'project' => $schema->string()->description(__('plugins.mcp.tools.start_check.project.description'))
                ->required(),
            'reach' => $schema->string()->enum(array_column(RunReach::CHECKS, 'value'))
                ->description(__('plugins.mcp.tools.start_check.reach.description')),
        ];
    }
}
