<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\TakePlayTicket;

use App\Engine\Options\Option;
use Domain\Artifacts\Commands\ArtifactCommand;
use Domain\Artifacts\Dto\PlayEntry;
use Domain\Artifacts\Enums\PlayTicketType;

/**
 * The door takes a one-time code a browser sent it, from the page at one address to the door at another.
 *
 * @extends ArtifactCommand<Option<PlayEntry>>
 */
final readonly class TakePlayTicketCommand extends ArtifactCommand
{
    public function __construct(
        public string $ticket,
        public PlayTicketType $type,
        public string $origin,
        public string $doorOrigin,
    ) {}
}
