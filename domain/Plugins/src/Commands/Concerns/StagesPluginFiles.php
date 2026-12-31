<?php

declare(strict_types=1);

namespace Domain\Plugins\Commands\Concerns;

use App\Engine\Bus\Command;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Options\Option;
use Domain\Plugins\Support\StagedPluginFiles;
use Override;

/**
 * Fetches the files of a plugin before the transaction. The handler says from where in `sourceOf`.
 *
 * @template TCommand of Command&AuthenticatedCommand
 */
trait StagesPluginFiles
{
    /**
     * The files of the source, fetched before the transaction.
     *
     * @param  TCommand  $command
     * @return StagedPluginFiles
     */
    #[Override]
    public function stagedFor(Command $command): StagedPluginFiles
    {
        $actor = $this->actors->actorOf($command->authenticatedActorId);

        return $this->stager->filesForOwner($actor, fn (): Option => $this->sourceOf($command));
    }
}
