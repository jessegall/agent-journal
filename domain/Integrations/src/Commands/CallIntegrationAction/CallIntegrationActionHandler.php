<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\CallIntegrationAction;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\CommandBus;
use Domain\Core\Agents\Contracts\CurrentInbox;
use Domain\Integrations\Actions\ActionRequestBuilder;
use Domain\Integrations\Actions\ActionSender;
use Domain\Integrations\Actions\OfferedAction;
use Domain\Integrations\Actions\OfferedActionReader;
use Domain\Integrations\Commands\CreateIntegrationCall\CreateIntegrationCallCommand;
use Domain\Integrations\Commands\CreateIntegrationChange\CreateIntegrationChangeCommand;
use Domain\Integrations\Data\CreateIntegrationCallData;
use Domain\Integrations\Data\CreateIntegrationChangeData;
use Domain\Integrations\Data\PreparedRequestData;
use Domain\Integrations\Enums\CallOutcome;
use Domain\Integrations\Exceptions\ActionRefused;
use Domain\Integrations\Exceptions\IntegrationChangeRefused;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Support\ChatAccess;
use Domain\Integrations\Support\InstallationAddress;
use Generator;

/**
 * Does an action for an agent: sends a read at once, and prepares anything its owner allows first.
 */
#[Handles(CallIntegrationActionCommand::class)]
final readonly class CallIntegrationActionHandler extends CommandHandler
{
    public function __construct(
        private OfferedActionReader $offers,
        private ActionRequestBuilder $requests,
        private ActionSender $sender,
        private ChatAccess $access,
        private CommandBus $commands,
        private CurrentInbox $inbox,
        private InstallationAddress $address,
    ) {}

    /**
     * The answer of the service, or where the owner decides about the prepared change; the call of a service is kept,
     * also when it is refused.
     *
     * @param  CallIntegrationActionCommand  $command
     * @param  Actor  $actor
     * @return Generator<mixed, CreateIntegrationCallCommand, mixed, ActionRefused|array<string, mixed>>
     *
     * @throws ActionRefused
     * @throws IntegrationChangeRefused
     */
    public function handle(CallIntegrationActionCommand $command, Actor $actor): Generator
    {
        $reference = $command->data->action;
        $offer = $this->offers->get($actor->actorId(), $reference);
        $request = $this->requests->build($offer->action, $command->data->arguments);

        $this->access->assertReaches($actor->actorId(), $offer, $request);

        if ($offer->needsApproval) {
            return $this->prepare($offer, $request);
        }

        try {
            $output = $this->sender->send(
                $offer,
                $this->access->permitToCall($actor->actorId(), $offer),
                $request,
                fn (): OfferedAction => $this->offers->get($actor->actorId(), $reference),
            );
        } catch (ActionRefused $refused) {
            foreach ($refused->callOutcome() as $outcome) {
                yield from $this->keepCall($offer, $actor, $outcome, $refused->isSignedOut());
            }

            return $refused;
        }

        yield from $this->keepCall($offer, $actor, $output->callOutcome());

        try {
            $this->offers->get($actor->actorId(), $reference);
        } catch (ActionRefused $cancelled) {
            return $cancelled;
        }

        return [
            'external' => true,
            ...$output->toArray(),
        ];
    }

    /**
     * Keeps the call the actor made of the action, unless its integration is gone by now.
     *
     * @param  OfferedAction  $offer
     * @param  Actor  $actor
     * @param  CallOutcome  $outcome
     * @param  bool  $isSignInRefused
     * @return Generator<int, CreateIntegrationCallCommand, mixed, void>
     */
    private function keepCall(
        OfferedAction $offer,
        Actor $actor,
        CallOutcome $outcome,
        bool $isSignInRefused = false,
    ): Generator {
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

        yield new CreateIntegrationCallCommand($offer->accountId, $data);
    }

    /**
     * Prepares the change and says where it is decided.
     *
     * @param  OfferedAction  $offer
     * @param  PreparedRequestData  $request
     * @return array<string, mixed>
     */
    private function prepare(OfferedAction $offer, PreparedRequestData $request): array
    {
        $data = CreateIntegrationChangeData::new(
            $offer->action->label,
            $offer->reference(),
            $request,
            $this->inbox->id(),
        );

        $change = $this->commands->dispatch(new CreateIntegrationChangeCommand($offer->accountId, $data));

        return [
            'change' => $change->id,
            'state' => $change->status->value,
            'link' => $this->address->route('integrations.changes.show', ['change' => $change->id]),
            'note' => self::preparedPrompt(),
        ];
    }

    /**
     * What the agent does while the change waits.
     */
    private static function preparedPrompt(): string
    {
        return __('integrations.prompts.change_prepared');
    }
}
