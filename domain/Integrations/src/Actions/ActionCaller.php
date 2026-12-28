<?php

declare(strict_types=1);

namespace Domain\Integrations\Actions;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Http\Support\WaitingRequests;
use Domain\Core\Agents\Contracts\CurrentInbox;
use Domain\Integrations\Actions\ActionRequestBuilder;
use Domain\Integrations\Actions\ActionSender;
use Domain\Integrations\Actions\OfferedAction;
use Domain\Integrations\Actions\OfferedActionReader;
use Domain\Integrations\Commands\CreateIntegrationCall\CreateIntegrationCallCommand;
use Domain\Integrations\Commands\CreateIntegrationChange\CreateIntegrationChangeCommand;
use Domain\Integrations\Data\ActionOutputData;
use Domain\Integrations\Data\CallIntegrationActionData;
use Domain\Integrations\Data\CreateIntegrationCallData;
use Domain\Integrations\Data\CreateIntegrationChangeData;
use Domain\Integrations\Data\PreparedRequestData;
use Domain\Integrations\Dto\ActionCallResult;
use Domain\Integrations\Enums\CallOutcome;
use Domain\Integrations\Exceptions\ActionRefused;
use Domain\Integrations\Exceptions\IntegrationChangeRefused;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Resources\IntegrationChangeResource;
use Domain\Integrations\Support\ChatAccess;

/**
 * Does an action for an agent: sends a read at once, and prepares anything its owner allows first. The request leaves
 * outside every transaction, so none is sent twice, and a command keeps what came of it.
 */
final readonly class ActionCaller
{
    public function __construct(
        private OfferedActionReader $offers,
        private ActionRequestBuilder $requests,
        private ActionSender $sender,
        private ChatAccess $access,
        private CommandBus $commands,
        private CurrentInbox $inbox,
        private WaitingRequests $waiting,
    ) {}

    /**
     * The answer of the service, or the change its owner decides about first; the call of a service is kept, also when
     * it is refused.
     *
     * @param  CallIntegrationActionData  $data
     * @param  Actor  $actor
     * @return ActionCallResult
     *
     * @throws ActionRefused
     * @throws IntegrationChangeRefused
     */
    public function call(CallIntegrationActionData $data, Actor $actor): ActionCallResult
    {
        $reference = $data->action;
        $offer = $this->offers->get($actor->actorId(), $reference);
        $request = $this->requests->build($offer->action, $data->arguments);

        $this->access->assertReaches($actor->actorId(), $offer, $request);

        if ($offer->needsApproval) {
            return ActionCallResult::ofChange($this->prepare($offer, $request));
        }

        try {
            $output = $this->send($offer, $request, $actor);
        } catch (ActionRefused $refused) {
            foreach ($refused->callOutcome() as $outcome) {
                $this->keepCall($offer, $actor, $outcome, $refused->isSignedOut());
            }

            return ActionCallResult::ofRefusal($refused);
        }

        $this->keepCall($offer, $actor, $output->callOutcome());

        try {
            $this->offers->get($actor->actorId(), $reference);
        } catch (ActionRefused $cancelled) {
            return ActionCallResult::ofRefusal($cancelled);
        }

        return ActionCallResult::ofOutput($output);
    }

    /**
     * The answer of the service, for which only so many requests wait at once; one too many is refused before anything
     * leaves.
     *
     * @param  OfferedAction  $offer
     * @param  PreparedRequestData  $request
     * @param  Actor  $actor
     * @return ActionOutputData
     *
     * @throws ActionRefused
     */
    private function send(OfferedAction $offer, PreparedRequestData $request, Actor $actor): ActionOutputData
    {
        $permit = $this->access->permitToCall($offer);
        $offered = fn (): OfferedAction => $this->offers->get($actor->actorId(), $offer->reference());

        return $this->waiting
            ->run(fn (): ActionOutputData => $this->sender->send($offer, $permit, $request, $offered))
            ->getOrThrow(ActionRefused::busy());
    }

    /**
     * Keeps the call the actor made of the action, unless its integration is gone by now.
     *
     * @param  OfferedAction  $offer
     * @param  Actor  $actor
     * @param  CallOutcome  $outcome
     * @param  bool  $isSignInRefused
     */
    private function keepCall(
        OfferedAction $offer,
        Actor $actor,
        CallOutcome $outcome,
        bool $isSignInRefused = false,
    ): void {
        if (IntegrationAccount::findById($offer->accountId)->isEmpty()) {
            return;
        }

        $data = CreateIntegrationCallData::new(
            $actor->actorId(),
            $offer->action->label,
            $outcome,
            $this->inbox->id(),
            $isSignInRefused,
        );

        $this->commands->dispatch(new CreateIntegrationCallCommand($offer->accountId, $data));
    }

    /**
     * Prepares the change, for the owner to decide about.
     */
    private function prepare(OfferedAction $offer, PreparedRequestData $request): IntegrationChangeResource
    {
        $data = CreateIntegrationChangeData::new(
            $offer->action->label,
            $offer->reference(),
            $request,
            $this->inbox->id(),
        );

        return $this->commands->dispatch(new CreateIntegrationChangeCommand($offer->accountId, $data));
    }
}
