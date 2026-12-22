<?php

declare(strict_types=1);

namespace Domain\Plugins\Commands\CancelPluginCheck;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginCheckRun;
use Domain\Plugins\Support\OwnerOnly;

/**
 * Cancels the run when an owner asks.
 */
#[Handles(CancelPluginCheckCommand::class)]
final readonly class CancelPluginCheckHandler extends CommandHandler
{
    public function handle(CancelPluginCheckCommand $command, Plugin $plugin, PluginCheckRun $run, Actor $actor): bool
    {
        OwnerOnly::assert($actor);

        return $run->cancel();
    }
}
