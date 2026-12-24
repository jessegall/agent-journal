<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\TryServiceAgain;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Integrations\Actions\ActionRequestBuilder;
use Domain\Integrations\Actions\ActionSender;
use Domain\Integrations\Actions\OfferedAction;
use Domain\Integrations\Commands\CreateIntegrationCall\CreateIntegrationCallCommand;
use Domain\Integrations\Data\CreateIntegrationCallData;
use Domain\Integrations\Enums\CallOutcome;
use Domain\Integrations\Exceptions\ActionRefused;
use Domain\Integrations\Models\DescribedService;
use Domain\Integrations\Models\IntegrationCall;
use Generator;

#[Handles(TryServiceAgainCommand::class)]
final readonly class TryServiceAgainHandler extends CommandHandler
{
    public function __construct(private ActionRequestBuilder $requests, private ActionSender $sender) {}

    /**
     * Keeps what came of the call, as of any other.
     *
     * @param  DescribedService  $service
     * @param  Actor  $actor
     * @return Generator<mixed, CreateIntegrationCallCommand, mixed, IntegrationCall>
     *
     * @throws ActionRefused
     */
    public function handle(DescribedService $service, Actor $actor): Generator
    {
        $offer = $service->offerToRead($actor)->getOrThrow(ActionRefused::unavailable());

        return yield new CreateIntegrationCallCommand($offer->accountId, $this->callOf($offer, $actor));
    }

    /**
     * Does the action, and says what came of it.
     */
    private function callOf(OfferedAction $offer, Actor $actor): CreateIntegrationCallData
    {
        $request = $this->requests->build($offer->action, []);
        $isSignInRefused = false;

        try {
            $outcome = $this->sender->send($offer, $request, static fn (): bool => true)->callOutcome();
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
