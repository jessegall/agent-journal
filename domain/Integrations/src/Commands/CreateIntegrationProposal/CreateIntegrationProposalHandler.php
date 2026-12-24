<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\CreateIntegrationProposal;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Settings\Contracts\Settings;
use Domain\Integrations\Data\CreateIntegrationProposalData;
use Domain\Integrations\Data\ReadActionData;
use Domain\Integrations\Dto\NewProposal;
use Domain\Integrations\Dto\ProposedService;
use Domain\Integrations\Exceptions\IntegrationProposalRefused;
use Domain\Integrations\Jobs\DockNewIntegrationProposal;
use Domain\Integrations\Models\IntegrationProposal;
use Domain\Integrations\Support\InstallationAddress;
use Domain\Integrations\Support\OutsideText;
use Domain\Integrations\Support\ProposalDeciderReader;
use Domain\Integrations\Support\ProposedServiceReader;
use Generator;

/**
 * Keeps what an agent proposes until its user decides. Nothing is sent to the service, and nothing of it works yet.
 */
#[Handles(CreateIntegrationProposalCommand::class)]
final readonly class CreateIntegrationProposalHandler extends CommandHandler
{
    public function __construct(
        private Settings $settings,
        private ProposalDeciderReader $deciders,
        private ProposedServiceReader $services,
        private InstallationAddress $address,
    ) {}

    /**
     * What waits for the user now, as the agent reads it.
     *
     * @param  CreateIntegrationProposalData  $data
     * @param  Actor  $actor
     * @return Generator<mixed, DockNewIntegrationProposal, mixed, array<string, mixed>>
     *
     * @throws IntegrationProposalRefused
     */
    public function handle(CreateIntegrationProposalData $data, Actor $actor): Generator
    {
        if (! $this->settings->switchOf(IntegrationProposal::ENABLED)) {
            throw IntegrationProposalRefused::switchedOff();
        }

        $chat = $this->deciders->read();
        $service = $this->services->read($data);

        $proposal = IntegrationProposal::create($actor, new NewProposal(
            $chat->ownerActorId->get(),
            $chat->id,
            $data->name->flatMap(OutsideText::plain(?, 80))->getOrElse($service->reading->name),
            OutsideText::plain($data->reason, 300)->getOrElse($service->reading->name),
            $service->reading,
        ));

        yield new DockNewIntegrationProposal($proposal->id);

        return $this->factsOf($proposal, $service);
    }

    /**
     * What the agent tells its user, with everything that was left out.
     *
     * @param  IntegrationProposal  $proposal
     * @param  ProposedService  $service
     * @return array<string, mixed>
     */
    private function factsOf(IntegrationProposal $proposal, ProposedService $service): array
    {
        return [
            'proposal' => $proposal->id,
            'state' => $proposal->status->value,
            'link' => $this->address->route('integrations.proposals.show', ['proposal' => $proposal->id]),
            'address' => $service->reading->destination,
            'signIn' => $service->reading->signInWords(),
            'actions' => array_map(self::factsOfAction(...), $service->reading->actions),
            'leftOut' => $service->leftOut,
            'note' => __('integrations.prompts.proposal_waits'),
        ];
    }

    /**
     * What the agent reads of one action it proposed.
     *
     * @param  ReadActionData  $action
     * @return array<string, mixed>
     */
    private static function factsOfAction(ReadActionData $action): array
    {
        return [
            ...$action->facts(),
            'change' => 'new',
        ];
    }
}
