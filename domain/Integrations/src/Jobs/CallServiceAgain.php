<?php

declare(strict_types=1);

namespace Domain\Integrations\Jobs;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Contracts\Job;
use Domain\Integrations\Actions\ActionRequestBuilder;
use Domain\Integrations\Actions\ActionSender;
use Domain\Integrations\Actions\OfferedAction;
use Domain\Integrations\Commands\CreateIntegrationCall\CreateIntegrationCallCommand;
use Domain\Integrations\Data\CreateIntegrationCallData;
use Domain\Integrations\Dto\KeyPermit;
use Domain\Integrations\Enums\CallOutcome;
use Domain\Integrations\Exceptions\ActionRefused;
use Domain\Integrations\Models\DescribedService;
use Domain\Integrations\Support\UserAccess;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Does an action of a service that only reads, for the user who wants to know whether it answers again.
 */
final class CallServiceAgain implements Job, ShouldQueue
{
    public int $tries = 1;

    /**
     * It waits on another service for up to its time limit: it runs on the worker for long jobs.
     */
    public string $connection = 'long';

    public function __construct(public readonly string $serviceId, public readonly string $actorId) {}

    /**
     * Keeps what came of the call, as of any other; nothing for a service that is gone by now.
     */
    public function handle(
        ActionRequestBuilder $requests,
        ActionSender $sender,
        UserAccess $access,
        ActorResolver $actors,
        CommandBus $commands,
    ): void {
        $actor = $actors->actorOf($this->actorId);

        foreach (DescribedService::findById($this->serviceId) as $service) {
            foreach ($service->offerToRead($actor) as $offer) {
                $permit = $access->permitFor($actor, $service->account);
                $data = $this->callOf($offer, $actor, $permit, $requests, $sender);

                $commands->dispatch(new CreateIntegrationCallCommand($offer->accountId, $data));
            }
        }
    }

    /**
     * Does the action, and says what came of it.
     */
    private function callOf(
        OfferedAction $offer,
        Actor $actor,
        KeyPermit $permit,
        ActionRequestBuilder $requests,
        ActionSender $sender,
    ): CreateIntegrationCallData {
        $request = $requests->build($offer->action, []);
        $isSignInRefused = false;

        try {
            $outcome = $sender->send($offer, $permit, $request, static fn (): bool => true)->callOutcome();
        } catch (ActionRefused $refused) {
            $outcome = $refused->callOutcome()->getOrElse(CallOutcome::Refused);
            $isSignInRefused = $refused->isSignedOut();
        }

        return CreateIntegrationCallData::new(
            actorId: $actor->actorId(),
            action: $offer->action->label,
            outcome: $outcome,
            isSignInRefused: $isSignInRefused,
        );
    }
}
