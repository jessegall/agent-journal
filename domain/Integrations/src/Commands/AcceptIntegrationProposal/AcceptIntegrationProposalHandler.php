<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\AcceptIntegrationProposal;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\Command;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\StagesData;
use App\Engine\Options\Some;
use App\Engine\Secrets\StagedSeal;
use App\Engine\Secrets\StagedSeals;
use Domain\Integrations\Dto\SealedIntegration;
use Domain\Integrations\Exceptions\ProposalMoved;
use Domain\Integrations\Jobs\EraseAccountToken;
use Domain\Integrations\Jobs\WriteProposalOutcome;
use Domain\Integrations\Models\DescribedService;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Models\IntegrationProposal;
use Domain\Integrations\Support\SignInSeal;
use Generator;
use Override;

/**
 * Approves a proposal with its sign-in staged before the transaction.
 *
 * @implements StagesData<AcceptIntegrationProposalCommand>
 */
#[Handles(AcceptIntegrationProposalCommand::class)]
final readonly class AcceptIntegrationProposalHandler extends CommandHandler implements StagesData
{
    public function __construct(
        private ActorResolver $actors,
        private StagedSeals $seals,
        private SignInSeal $signIns,
    ) {}

    /**
     * The reviewed service and its sealed sign-in.
     *
     * @param  AcceptIntegrationProposalCommand  $command
     * @return StagedSeal<array{owner: string, proposer: string, service: SealedIntegration}>
     */
    #[Override]
    public function stagedFor(Command $command): StagedSeal
    {
        $proposal = IntegrationProposal::query()->findOrFail($command->proposalId);
        $actor = $this->actors->actorOf($command->authenticatedActorId);

        $proposal->assertDecidableBy($actor);

        $owner = $this->ownerOf($proposal, $command);
        $data = $command->data->proposedBy($proposal->actor_id);

        return $this->seals->of(fn ($seal) => new Some([
            'owner' => $owner,
            'proposer' => $proposal->actor_id,
            'service' => $this->signIns->sealIntegration($data, $owner, $seal),
        ]));
    }

    /**
     * Makes the integration of the user who approves it, or changes the one there is, and writes so to the agent;
     * refused before anything is sealed when the proposal is not the user's to decide, or ended.
     *
     * @param  AcceptIntegrationProposalCommand  $command
     * @param  IntegrationProposal  $proposal
     * @param  Actor  $actor
     * @param  StagedSeal<array{owner: string, proposer: string, service: SealedIntegration}>  $seal
     * @return Generator<mixed, EraseAccountToken|WriteProposalOutcome, mixed, IntegrationProposal>
     */
    public function handle(
        AcceptIntegrationProposalCommand $command,
        IntegrationProposal $proposal,
        Actor $actor,
        StagedSeal $seal,
    ): Generator {
        $proposal->assertDecidableBy($actor);

        $staged = $seal->take()->get();

        if ($staged['owner'] !== $this->ownerOf($proposal, $command) || $staged['proposer'] !== $proposal->actor_id) {
            throw ProposalMoved::whileApproving();
        }

        if ($proposal->isChange()) {
            $service = $proposal->getService();

            foreach ($service->describeAgain($actor, $staged['service']) as $unused) {
                yield new EraseAccountToken($unused);
            }
        } else {
            $service = DescribedService::create($actor, $staged['service']);
        }

        $proposal->approve($actor, $service);

        yield new WriteProposalOutcome($proposal->id);

        return $proposal;
    }

    /**
     * The owner of the sign-in for the proposal's service.
     */
    private function ownerOf(IntegrationProposal $proposal, AcceptIntegrationProposalCommand $command): string
    {
        if ($proposal->isChange()) {
            return $proposal->getService()->account->secretOwner();
        }

        return IntegrationAccount::describedSecretOwner($command->authenticatedActorId, $command->data->accountId);
    }
}
