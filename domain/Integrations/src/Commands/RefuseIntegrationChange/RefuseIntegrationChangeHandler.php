<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\RefuseIntegrationChange;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Integrations\Commands\CreateIntegrationCall\CreateIntegrationCallCommand;
use Domain\Integrations\Enums\CallOutcome;
use Domain\Integrations\Jobs\WriteChangeOutcome;
use Domain\Integrations\Models\IntegrationChange;
use Generator;

#[Handles(RefuseIntegrationChangeCommand::class)]
final readonly class RefuseIntegrationChangeHandler extends CommandHandler
{
    /**
     * Ends the change, keeps that the call was denied, and writes so to its agent.
     *
     * @param  RefuseIntegrationChangeCommand  $command
     * @param  IntegrationChange  $change
     * @param  Actor  $actor
     * @return Generator<mixed, CreateIntegrationCallCommand|WriteChangeOutcome, mixed, IntegrationChange>
     */
    public function handle(RefuseIntegrationChangeCommand $command, IntegrationChange $change, Actor $actor): Generator
    {
        $change->refuse($actor, $command->data->reason);

        yield new CreateIntegrationCallCommand($change->account_id, $change->callThatWas(CallOutcome::Denied));
        yield new WriteChangeOutcome($command->changeId);

        return $change;
    }
}
