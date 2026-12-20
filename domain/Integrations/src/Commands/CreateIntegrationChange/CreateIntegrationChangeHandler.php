<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\CreateIntegrationChange;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Integrations\Data\CreateIntegrationChangeData;
use Domain\Integrations\Jobs\DockNewIntegrationChange;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Models\IntegrationChange;
use Generator;

#[Handles(CreateIntegrationChangeCommand::class)]
final readonly class CreateIntegrationChangeHandler extends CommandHandler
{
    /**
     * Makes the change and shows it in the chat of the agent; gives back the one that waits when it is the same.
     *
     * @param  IntegrationAccount  $account
     * @param  Actor  $actor
     * @param  CreateIntegrationChangeData  $data
     * @return Generator<mixed, DockNewIntegrationChange, mixed, IntegrationChange>
     */
    public function handle(IntegrationAccount $account, Actor $actor, CreateIntegrationChangeData $data): Generator
    {
        $change = IntegrationChange::create($account, $actor, $data);

        if ($change->wasRecentlyCreated) {
            yield new DockNewIntegrationChange($change->id);
        }

        return $change;
    }
}
