<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Secrets\StagedSeal;
use Domain\Integrations\Commands\AcceptIntegrationProposal\AcceptIntegrationProposalCommand;
use Domain\Integrations\Dto\SealedIntegration;
use Domain\Integrations\Exceptions\ProposalMoved;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Models\IntegrationProposal;

/**
 * Reads what was staged to approve a proposal, and for whom its sign-in is.
 */
final readonly class ProposalStaging
{
    /**
     * The owner of the sign-in for the proposal's service.
     */
    public function ownerOf(IntegrationProposal $proposal, AcceptIntegrationProposalCommand $command): string
    {
        if ($proposal->isChange()) {
            return $proposal->getService()->account->secretOwner();
        }

        return IntegrationAccount::describedSecretOwner($command->authenticatedActorId, $command->data->accountId);
    }

    /**
     * The staged service and sign-in; refused when the proposal changed since they were staged.
     *
     * @param  StagedSeal<array{owner: string, proposer: string, service: SealedIntegration}>  $seal
     * @param  IntegrationProposal  $proposal
     * @param  AcceptIntegrationProposalCommand  $command
     * @return array{owner: string, proposer: string, service: SealedIntegration}
     */
    public function take(
        StagedSeal $seal,
        IntegrationProposal $proposal,
        AcceptIntegrationProposalCommand $command,
    ): array {
        $staged = $seal->take()->get();

        if ($staged['owner'] !== $this->ownerOf($proposal, $command) || $staged['proposer'] !== $proposal->actor_id) {
            throw ProposalMoved::whileApproving();
        }

        return $staged;
    }
}
