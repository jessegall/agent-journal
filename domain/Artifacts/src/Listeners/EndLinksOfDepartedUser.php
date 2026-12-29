<?php

declare(strict_types=1);

namespace Domain\Artifacts\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Options\Some;
use App\Events\ActorLeft;
use Domain\Artifacts\Commands\EndArtifactLinks\EndArtifactLinksCommand;
use Domain\Artifacts\Enums\LinkEndReason;

/**
 * Ends the links of a user who left the journal.
 */
final readonly class EndLinksOfDepartedUser
{
    public function __construct(private CommandBus $commands) {}

    public function handle(ActorLeft $event): void
    {
        $this->commands->dispatch(new EndArtifactLinksCommand(
            LinkEndReason::AccountGone,
            issuerActorId: new Some($event->actorId),
        ));
    }
}
