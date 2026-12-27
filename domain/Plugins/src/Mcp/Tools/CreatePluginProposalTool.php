<?php

declare(strict_types=1);

namespace Domain\Plugins\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Mcp\Attributes\UseWords;
use App\Mcp\CommandTool;
use Domain\Plugins\Commands\CreatePluginProposal\CreatePluginProposalCommand;
use Domain\Plugins\Enums\PluginSourceType;
use Domain\Plugins\Models\PluginProposal;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

/**
 * Proposes to install or update a plugin, which the user of the agent approves.
 */
#[Name('plugin_proposals_create')]
#[UseWords('plugins.mcp.tools.propose.done')]
#[Policy(PluginProposal::class, Authorize::Create)]
#[Description('plugins.mcp.tools.propose.description')]
final class CreatePluginProposalTool extends CommandTool
{
    protected string $command = CreatePluginProposalCommand::class;

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'source' => $schema->string()->enum(PluginSourceType::class)
                ->description(__('plugins.mcp.tools.stage_release.source.description'))->required(),
            'location' => $schema->string()->description(__('plugins.mcp.tools.stage_release.location.description'))
                ->required(),
            'reason' => $schema->string()->description(__('plugins.mcp.tools.propose.reason.description'))->required(),
            'revision' => $schema->string()->description(__('plugins.mcp.tools.stage_release.revision.description')),
            'commit' => $schema->string()->description(__('plugins.mcp.tools.stage_release.commit.description')),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function outputOf(mixed $result): string
    {
        return __('plugins.mcp.tools.propose.made');
    }
}
