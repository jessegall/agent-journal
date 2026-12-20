<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\AllowIntegrationChange;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Integrations\Jobs\SendIntegrationChange;
use Domain\Integrations\Models\IntegrationChange;
use Generator;

#[Handles(AllowIntegrationChangeCommand::class)]
final readonly class AllowIntegrationChangeHandler extends CommandHandler
{
    /**
     * Takes the right to send the change and has it sent.
     *
     * @param  AllowIntegrationChangeCommand  $command
     * @param  IntegrationChange  $change
     * @param  Actor  $actor
     * @return Generator<mixed, SendIntegrationChange, mixed, IntegrationChange>
     */
    public function handle(AllowIntegrationChangeCommand $command, IntegrationChange $change, Actor $actor): Generator
    {
        $change->allow($actor);

        yield new SendIntegrationChange($command->changeId);

        return $change;
    }
}
