<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\CreateIntegrationProposal;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\Option;
use App\Engine\Settings\Contracts\Settings;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Integrations\Data\CreateIntegrationProposalData;
use Domain\Integrations\Dto\MadeProposal;
use Domain\Integrations\Dto\NewProposal;
use Domain\Integrations\Dto\ProposedChange;
use Domain\Integrations\Dto\ProposedService;
use Domain\Integrations\Exceptions\IntegrationProposalRefused;
use Domain\Integrations\Jobs\DockNewIntegrationProposal;
use Domain\Integrations\Models\DescribedService;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Models\IntegrationProposal;
use Domain\Integrations\Support\ChatOwnerAccountReader;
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
        private ChatOwnerAccountReader $accounts,
    ) {}

    /**
     * The proposal that waits for the user now.
     *
     * @param  CreateIntegrationProposalData  $data
     * @param  Actor  $actor
     * @return Generator<mixed, DockNewIntegrationProposal, mixed, MadeProposal>
     *
     * @throws IntegrationProposalRefused
     */
    public function handle(CreateIntegrationProposalData $data, Actor $actor): Generator
    {
        if (! $this->settings->switchOf(IntegrationProposal::ENABLED)) {
            throw IntegrationProposalRefused::switchedOff();
        }

        $chat = $this->deciders->read();
        $changed = $data->integration->map($this->changedBy($actor, $chat, ?));
        $service = $this->services->read($data, $changed);

        $proposal = IntegrationProposal::create($actor, self::newProposalOf($data, $service, $chat, $changed));

        yield new DockNewIntegrationProposal($proposal->id);

        return new MadeProposal($proposal->id, $service->leftOut);
    }

    /**
     * The integration of the user who decides that the agent may use; any other is not found.
     */
    private function changedBy(Actor $agent, InboxContract $chat, string $accountId): DescribedService
    {
        $owned = IntegrationAccount::query()->forOwners([$chat->ownerActorId->get()])->whereKey($accountId);

        return DescribedService::query()
            ->forAccounts($owned)
            ->option()
            ->filter(fn (DescribedService $service): bool => $this->accounts->includes($agent, $service->account))
            ->getOrThrow(IntegrationProposalRefused::unknownIntegration());
    }

    /**
     * What the agent proposes, under the name it gives, or else the one the integration or the service has.
     *
     * @param  CreateIntegrationProposalData  $data
     * @param  ProposedService  $service
     * @param  InboxContract  $chat
     * @param  Option<DescribedService>  $changed
     * @return NewProposal
     */
    private static function newProposalOf(
        CreateIntegrationProposalData $data,
        ProposedService $service,
        InboxContract $chat,
        Option $changed,
    ): NewProposal {
        $name = $data->name->flatMap(OutsideText::plain(?, 80))->getOrElse($service->reading->name);
        $reason = OutsideText::plain($data->reason, 300)->getOrElse($service->reading->name);

        $change = $changed->map(
            static fn (DescribedService $service): ProposedChange => new ProposedChange(
                $service->id,
                $service->version,
            ),
        );

        return new NewProposal(
            $chat->ownerActorId->get(),
            $chat->id,
            $name,
            $reason,
            $service->reading,
            $change,
        );
    }
}
