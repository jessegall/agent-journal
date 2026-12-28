<?php

declare(strict_types=1);

namespace App\Engine\States\Jobs;

use App\Engine\Bus\CommandBus;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\States\Commands\RenewToolCard\RenewToolCardCommand;
use App\Engine\States\Models\ToolCard;
use Illuminate\Contracts\Queue\ShouldBeUniqueUntilProcessing;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Attributes\UniqueFor;

/**
 * Writes every stale card anew, after a change that counts for all actors.
 */
#[UniqueFor(60)]
final readonly class RenewStaleCards implements BusMessage, ShouldBeUniqueUntilProcessing, ShouldQueue
{
    /**
     * Renews them one after the other.
     */
    public function handle(CommandBus $commands): void
    {
        foreach (ToolCard::query()->stale()->textsOf('actor_id') as $actorId) {
            $commands->dispatch(new RenewToolCardCommand($actorId));
        }
    }
}
