<?php

declare(strict_types=1);

namespace App\Engine\States\Commands\ClearStates;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\States\Models\ActorFrame;
use App\Engine\States\Models\ToolCard;
use App\Engine\States\QuietStackReader;
use App\Engine\States\StackLock;

#[Handles(ClearStatesCommand::class)]
final readonly class ClearStatesHandler extends CommandHandler
{
    public function __construct(private StackLock $lock, private QuietStackReader $quietStacks) {}

    /**
     * Puts one frame that says the stack was cleared in the place of all others, unless the stack changed a moment ago.
     */
    public function handle(ClearStatesCommand $command, Actor $actor): void
    {
        $this->lock->acquire($actor);

        if (! $this->quietStacks->isQuiet($actor)) {
            return;
        }

        ActorFrame::query()->forActor($command->actorId)->delete();
        ToolCard::query()->forActor($actor)->delete();

        ActorFrame::markCleared($actor);
    }
}
