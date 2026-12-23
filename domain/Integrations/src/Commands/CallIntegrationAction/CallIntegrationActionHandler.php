<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\CallIntegrationAction;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Core\Agents\Contracts\CurrentInbox;
use Domain\Integrations\Actions\ActionRequestBuilder;
use Domain\Integrations\Actions\ActionSender;
use Domain\Integrations\Actions\OfferedAction;
use Domain\Integrations\Actions\OfferedActionReader;
use Domain\Integrations\Commands\CreateIntegrationChange\CreateIntegrationChangeCommand;
use Domain\Integrations\Data\CreateIntegrationChangeData;
use Domain\Integrations\Data\PreparedRequestData;
use Domain\Integrations\Exceptions\ActionRefused;
use Domain\Integrations\Exceptions\IntegrationChangeRefused;
use Domain\Integrations\Support\InstallationAddress;
use Domain\Profiles\ProfilesDomain;

/**
 * Does an action for an agent: sends a read at once, and prepares anything its owner allows first.
 */
#[Handles(CallIntegrationActionCommand::class)]
#[RequiresOptionalDomain(ProfilesDomain::class)]
final readonly class CallIntegrationActionHandler extends CommandHandler
{
    public function __construct(
        private OfferedActionReader $offers,
        private ActionRequestBuilder $requests,
        private ActionSender $sender,
        private CommandBus $commands,
        private CurrentInbox $inbox,
        private InstallationAddress $address,
    ) {}

    /**
     * The answer of the service, or where the owner decides about the prepared change.
     *
     * @param  CallIntegrationActionCommand  $command
     * @param  Actor  $actor
     * @return array<string, mixed>
     *
     * @throws ActionRefused
     * @throws IntegrationChangeRefused
     */
    public function handle(CallIntegrationActionCommand $command, Actor $actor): array
    {
        $reference = $command->data->action;
        $offer = $this->offers->get($actor->actorId(), $reference);
        $request = $this->requests->build($offer->action, $command->data->arguments);

        if ($offer->needsApproval) {
            return $this->prepare($offer, $request);
        }

        $output = $this->sender->send($offer, $request, fn (): OfferedAction => (
            $this->offers->get($actor->actorId(), $reference)
        ));

        $this->offers->get($actor->actorId(), $reference);

        return [
            'external' => true,
            ...$output->toArray(),
        ];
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
