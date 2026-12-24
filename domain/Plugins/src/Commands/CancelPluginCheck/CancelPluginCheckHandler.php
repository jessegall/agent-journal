<?php

declare(strict_types=1);

namespace Domain\Plugins\Commands\CancelPluginCheck;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Plugins\Models\PluginCheckRun;
use Domain\Plugins\Support\OwnerOnly;

/**
 * Cancels the run when an owner asks.
 */
#[Handles(CancelPluginCheckCommand::class)]
final readonly class CancelPluginCheckHandler extends CommandHandler
{
    /**
     * Cancels the check, which only the owner of the journal may; whether it did, as one that ended stays as it is.
     */
    public function handle(PluginCheckRun $run, Actor $actor): bool
    {
        OwnerOnly::assert($actor);

        return $run->cancel();
    }
}
