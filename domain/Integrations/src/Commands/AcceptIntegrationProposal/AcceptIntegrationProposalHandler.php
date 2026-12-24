<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\AcceptIntegrationProposal;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\CommandBus;
use Domain\Integrations\Commands\CreateDescribedAccount\CreateDescribedAccountCommand;
use Domain\Integrations\Data\DescribedServiceData;
use Domain\Integrations\Jobs\WriteProposalOutcome;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Models\IntegrationProposal;
use Generator;

#[Handles(AcceptIntegrationProposalCommand::class)]
final readonly class AcceptIntegrationProposalHandler extends CommandHandler
{
    public function __construct(private CommandBus $commands) {}

    /**
     * Makes the integration of the user who approves it and writes so to the agent; refused before anything is sealed
     * when the proposal is not the user's to decide, or ended.
     *
     * @param  IntegrationProposal  $proposal
     * @param  DescribedServiceData  $data
     * @param  Actor  $actor
     * @return Generator<mixed, WriteProposalOutcome, mixed, IntegrationProposal>
     */
    public function handle(IntegrationProposal $proposal, DescribedServiceData $data, Actor $actor): Generator
    {
        $proposal->assertDecidableBy($actor);

        $account = $this->commands->dispatch(new CreateDescribedAccountCommand($data));

        $proposal->approve($actor, IntegrationAccount::query()->findOrFail($account->id));

        yield new WriteProposalOutcome($proposal->id);

        return $proposal;
    }
}
