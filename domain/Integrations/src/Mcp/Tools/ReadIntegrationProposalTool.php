<?php

declare(strict_types=1);

namespace Domain\Integrations\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Mcp\JournalTool;
use Domain\Integrations\Models\DescribedService;
use Domain\Integrations\Models\IntegrationProposal;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('integration_proposals_read')]
#[Policy(IntegrationProposal::class, Authorize::Read)]
#[Description('integrations.mcp.tools.read_proposal.description')]
final class ReadIntegrationProposalTool extends JournalTool
{
    /**
     * How far a proposal of the agent is, with the integration it became; a proposal of another agent is not found.
     */
    public function handle(Request $request, CurrentActor $current): Response
    {
        return IntegrationProposal::query()
            ->forActorId($current->actor()->actorId())
            ->whereKey($request->string('proposal')->toString())
            ->option()
            ->filter($this->allows(...))
            ->map(self::stateOf(...))
            ->getOrCall(static fn (): Response => Response::error(__('core.policy.unavailable')));
    }

    /**
     * How far the proposal is, as the agent reads it.
     */
    private static function stateOf(IntegrationProposal $proposal): Response
    {
        $integration = $proposal->findService()->map(static fn (DescribedService $service): array => [
            'integration' => $service->account_id,
            'version' => $service->version,
        ]);

        return Response::json([
            'proposal' => $proposal->id,
            'state' => $proposal->currentStatus()->value,
            ...$integration->getOrElse([]),
        ]);
    }

    /**
     * The id of the proposal.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'proposal' => $schema->string()
                ->description(__('integrations.mcp.tools.read_proposal.proposal.description'))
                ->required(),
        ];
    }
}
