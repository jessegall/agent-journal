<?php

declare(strict_types=1);

namespace App\Engine\States\Commands\RenewToolCard;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\States\StateStackHandler;

#[Handles(RenewToolCardCommand::class)]
final readonly class RenewToolCardHandler extends StateStackHandler
{
    /**
     * Writes the card of the stack as it stands now.
     */
    public function handle(RenewToolCardCommand $command, Actor $actor): void
    {
        $this->keepCard($actor);
    }
}
