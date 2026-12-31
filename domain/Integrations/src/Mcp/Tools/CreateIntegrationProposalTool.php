<?php

declare(strict_types=1);

namespace Domain\Integrations\Mcp\Tools;

use App\Engine\Drivers\Attributes\SensitiveTool;
use App\Mcp\Attributes\RequiresSkill;
use App\Mcp\CommandTool;
use Domain\Integrations\Commands\CreateIntegrationProposal\CreateIntegrationProposalCommand;
use Domain\Integrations\Data\ProposalReceiptData;
use Domain\Integrations\Data\ReadActionData;
use Domain\Integrations\Dto\MadeProposal;
use Domain\Integrations\Models\IntegrationProposal;
use Domain\Integrations\Support\InstallationAddress;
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

    public function __construct(private readonly InstallationAddress $address) {}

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

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function outputOf(mixed $result): mixed
    {
        if ($result instanceof MadeProposal) {
            return $this->factsOf($result);
        }

        return parent::outputOf($result);
    }

    /**
     * What the agent reads and passes on to its user, with everything that was left out; of an address that was not
     * read yet only that it waits.
     *
     * @param  MadeProposal  $made
     * @return ProposalReceiptData
     */
    private function factsOf(MadeProposal $made): ProposalReceiptData
    {
        $proposal = IntegrationProposal::query()->findOrFail($made->proposalId);
        $reading = $proposal->reading;

        $facts = [
            'proposal' => $proposal->id,
            'state' => $proposal->status->value,
            'link' => $this->address->route('integrations.proposals.show', ['proposal' => $proposal->id]),
            'address' => $reading->destination,
        ];

        if ($reading->isUnread()) {
            return ProposalReceiptData::from([
                ...$facts,
                'note' => self::addressPrompt(),
            ]);
        }

        return ProposalReceiptData::from([
            ...$facts,
            'signIn' => $reading->signInWords(),
            'needsKey' => $proposal->needsKey(),
            'actions' => self::actionFactsOf($proposal),
            'leftOut' => $made->leftOut,
            'note' => self::proposalPrompt(),
        ]);
    }

    /**
     * What the agent reads of each action that is new, changed or removed.
     *
     * @param  IntegrationProposal  $proposal
     * @return list<array<string, mixed>>
     */
    private static function actionFactsOf(IntegrationProposal $proposal): array
    {
        $read = array_column($proposal->reading->actions, null, 'key');
        $facts = [];

        foreach ($proposal->difference()->changes() as $difference) {
            $action = $read[$difference->action->key] ?? ReadActionData::from($difference->action);

            $facts[] = [
                ...$action->facts()->toArray(),
                'change' => $difference->change->value,
            ];
        }

        return $facts;
    }

    /**
     * What the agent does while the address of the service waits for approval.
     */
    private static function addressPrompt(): string
    {
        return __('integrations.prompts.address_waits');
    }

    /**
     * What the agent does while the proposal waits for approval.
     */
    private static function proposalPrompt(): string
    {
        return __('integrations.prompts.proposal_waits');
    }
}
