<?php

declare(strict_types=1);

namespace Domain\Integrations\Mcp\Tools;

use App\Mcp\Attributes\RequiresSkill;
use App\Mcp\Attributes\SensitiveTool;
use App\Mcp\CommandTool;
use Domain\Integrations\Commands\CreateIntegrationProposal\CreateIntegrationProposalCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[SensitiveTool]
#[RequiresSkill('integrations')]
#[Name('integration_proposals_create')]
#[Description('integrations.mcp.tools.create_proposal.description')]
final class CreateIntegrationProposalTool extends CommandTool
{
    protected string $command = CreateIntegrationProposalCommand::class;

    /**
     * The service as a spec or as an address, which of its actions to offer, what to change about an integration there is, and why.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'integration' => $schema->string()
                ->description(__('integrations.mcp.tools.create_proposal.integration.description')),
            'name' => $schema->string()
                ->description(__('integrations.mcp.tools.create_proposal.name.description')),
            'openapi' => $schema->string()
                ->description(__('integrations.mcp.tools.create_proposal.openapi.description')),
            'openapiUrl' => $schema->string()
                ->description(__('integrations.mcp.tools.create_proposal.openapi_url.description')),
            'mcpUrl' => $schema->string()
                ->description(__('integrations.mcp.tools.create_proposal.mcp_url.description')),
            'address' => $schema->string()
                ->description(__('integrations.mcp.tools.create_proposal.address.description')),
            'actions' => $schema->array()
                ->items($schema->string())
                ->description(__('integrations.mcp.tools.create_proposal.actions.description')),
            'removeActions' => $schema->array()
                ->items($schema->string())
                ->description(__('integrations.mcp.tools.create_proposal.remove_actions.description')),
            'reason' => $schema->string()
                ->description(__('integrations.mcp.tools.create_proposal.reason.description'))
                ->required(),
        ];
    }
}
