<?php

declare(strict_types=1);

namespace Domain\Integrations\Mcp\Tools;

use App\Mcp\Attributes\SensitiveTool;
use App\Mcp\CommandTool;
use Domain\Integrations\Commands\CreateIntegrationProposal\CreateIntegrationProposalCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[SensitiveTool]
#[Name('integration_proposals_create')]
#[Description('integrations.mcp.tools.create_proposal.description')]
final class CreateIntegrationProposalTool extends CommandTool
{
    protected string $command = CreateIntegrationProposalCommand::class;

    /**
     * The service as a spec, which of its actions to offer, and why.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'name' => $schema->string()
                ->description(__('integrations.mcp.tools.create_proposal.name.description')),
            'openapi' => $schema->string()
                ->description(__('integrations.mcp.tools.create_proposal.openapi.description'))
                ->required(),
            'address' => $schema->string()
                ->description(__('integrations.mcp.tools.create_proposal.address.description')),
            'actions' => $schema->array()
                ->items($schema->string())
                ->description(__('integrations.mcp.tools.create_proposal.actions.description')),
            'reason' => $schema->string()
                ->description(__('integrations.mcp.tools.create_proposal.reason.description'))
                ->required(),
        ];
    }
}
