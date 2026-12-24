<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\AcceptIntegrationProposal;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\CommandBus;
use Domain\Integrations\Commands\CreateDescribedService\CreateDescribedServiceCommand;
use Domain\Integrations\Commands\UpdateDescribedService\UpdateDescribedServiceCommand;
use Domain\Integrations\Data\DescribedServiceData;
use Domain\Integrations\Jobs\WriteProposalOutcome;
use Domain\Integrations\Models\DescribedService;
use Domain\Integrations\Models\IntegrationProposal;
use Generator;

#[Handles(AcceptIntegrationProposalCommand::class)]
final readonly class AcceptIntegrationProposalHandler extends CommandHandler
{
    public function __construct(private CommandBus $commands) {}

    /**
     * Makes the integration of the user who approves it, or changes the one there is, and writes so to the agent;
     * refused before anything is sealed when the proposal is not the user's to decide, or ended.
     *
     * @param  IntegrationProposal  $proposal
     * @param  DescribedServiceData  $data
     * @param  Actor  $actor
     * @return Generator<mixed, WriteProposalOutcome, mixed, IntegrationProposal>
     */
    public function handle(IntegrationProposal $proposal, DescribedServiceData $data, Actor $actor): Generator
    {
        $proposal->assertDecidableBy($actor);

        $saved = $this->commands->dispatch(self::commandFor($proposal, $data->proposedBy($proposal->actor_id)));
        $service = DescribedService::query()->findOrFail($saved->id);

        $proposal->approve($actor, $service);

        yield new WriteProposalOutcome($proposal->id);

        return $proposal;
    }

    /**
     * What saves the service: a change of its integration, or a new one.
     */
    private static function commandFor(
        IntegrationProposal $proposal,
        DescribedServiceData $data,
    ): CreateDescribedServiceCommand|UpdateDescribedServiceCommand {
        if ($proposal->isChange()) {
            return new UpdateDescribedServiceCommand($proposal->service_id->get(), $data);
        }

        return new CreateDescribedServiceCommand($data);
    }
}
