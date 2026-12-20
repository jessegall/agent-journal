<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\FinishIntegrationChange;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Integrations\Jobs\WriteChangeOutcome;
use Domain\Integrations\Models\IntegrationChange;
use Generator;

#[Handles(FinishIntegrationChangeCommand::class)]
final readonly class FinishIntegrationChangeHandler extends CommandHandler
{
    /**
     * Keeps the outcome and writes it to the agent that prepared the change.
     *
     * @param  IntegrationChange  $change
     * @param  FinishIntegrationChangeCommand  $command
     * @return Generator<mixed, WriteChangeOutcome, mixed, IntegrationChange>
     */
    public function handle(FinishIntegrationChangeCommand $command, IntegrationChange $change): Generator
    {
        $change->finish($command->data);

        yield new WriteChangeOutcome($command->changeId);

        return $change;
    }
}
