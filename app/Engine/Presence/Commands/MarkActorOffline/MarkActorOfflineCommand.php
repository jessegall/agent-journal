<?php

declare(strict_types=1);

namespace App\Engine\Presence\Commands\MarkActorOffline;

use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Command;
use App\Engine\Bus\Contracts\ConcernsActor;
use App\Engine\Options\Option;
use App\Engine\Presence\Resources\ActorPresenceResource;
use Override;

/**
 * Takes the actor offline at once, as when the driver it ran in closed; an actor that never gave a sign stays as it is.
 *
 * @extends Command<Option<ActorPresenceResource>>
 */
#[PageCommand]
final readonly class MarkActorOfflineCommand extends Command implements ConcernsActor
{
    public function __construct(public string $actorId) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function concernedActorId(): string
    {
        return $this->actorId;
    }
}
