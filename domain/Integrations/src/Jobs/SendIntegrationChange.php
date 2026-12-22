<?php

declare(strict_types=1);

namespace Domain\Integrations\Jobs;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Integrations\Actions\ActionSender;
use Domain\Integrations\Actions\OfferedAction;
use Domain\Integrations\Actions\OfferedActionReader;
use Domain\Integrations\Commands\FinishIntegrationChange\FinishIntegrationChangeCommand;
use Domain\Integrations\Data\FinishIntegrationChangeData;
use Domain\Integrations\Enums\IntegrationChangeStatus;
use Domain\Integrations\Exceptions\ActionRefused;
use Domain\Integrations\Models\IntegrationChange;
use Domain\Profiles\ProfilesDomain;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Sends a change its owner allowed, at most once.
 */
#[RequiresOptionalDomain(ProfilesDomain::class)]
final class SendIntegrationChange implements Job, ShouldQueue
{
    /**
     * A request that may have arrived is never sent again.
     */
    public int $tries = 1;

    /**
     * A change waits on another service for up to its time limit: it runs on the worker for long jobs.
     */
    public string $connection = 'long';

    public function __construct(public readonly string $changeId) {}

    /**
     * Sends exactly what was prepared, when the agent may still use the action, and keeps what came of it.
     */
    public function handle(OfferedActionReader $offers, ActionSender $sender, CommandBus $commands): void
    {
        foreach (IntegrationChange::query()->sendingInTime()->whereKey($this->changeId)->option() as $change) {
            $data = $this->send($change, $offers, $sender);

            $commands->dispatch(new FinishIntegrationChangeCommand($change->id, $data));
        }
    }

    /**
     * Sends the request and gives what came of it.
     */
    private function send(
        IntegrationChange $change,
        OfferedActionReader $offers,
        ActionSender $sender,
    ): FinishIntegrationChangeData {
        try {
            $offer = $offers->get($change->actor_id, $change->action);

            $sent = $sender->send($offer, $change->request, static fn (): OfferedAction => (
                $offers->get($change->actor_id, $change->action)
            ));
        } catch (ActionRefused $refused) {
            return FinishIntegrationChangeData::new($refused->outcome(), $refused->getMessage());
        }

        return FinishIntegrationChangeData::new(IntegrationChangeStatus::Sent, $sent->text);
    }
}
