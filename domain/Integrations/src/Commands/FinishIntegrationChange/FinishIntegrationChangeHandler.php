<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\FinishIntegrationChange;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Integrations\Commands\CreateIntegrationCall\CreateIntegrationCallCommand;
use Domain\Integrations\Jobs\WriteChangeOutcome;
use Domain\Integrations\Models\IntegrationChange;
use Generator;

#[Handles(FinishIntegrationChangeCommand::class)]
final readonly class FinishIntegrationChangeHandler extends CommandHandler
{
    /**
     * Keeps the outcome and the call it was, and writes it to the agent that prepared the change.
     *
     * @param  IntegrationChange  $change
     * @param  FinishIntegrationChangeCommand  $command
     * @return Generator<mixed, CreateIntegrationCallCommand|WriteChangeOutcome, mixed, IntegrationChange>
     */
    public function handle(FinishIntegrationChangeCommand $command, IntegrationChange $change): Generator
    {
        $change->finish($command->data);

        foreach ($command->data->call as $outcome) {
            $call = $change->callThatWas($outcome, $command->data->isSignInRefused);

            yield new CreateIntegrationCallCommand($change->account_id, $call);
        }

        yield new WriteChangeOutcome($command->changeId);

        return $change;
    }
}
