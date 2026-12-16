<?php

declare(strict_types=1);

namespace App\Engine\Publishing\Commands\CreatePublicationVersion;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Publishing\Data\CreatePublicationVersionData;
use App\Engine\Publishing\Enums\PublicationMode;

/**
 * Keeps the version of an agent's files that holds exactly the files given, the newest when nothing changed, else the
 * next one, and puts it in use when it is the delivery requested last; the publication is made the first time.
 */
final readonly class CreatePublicationVersionCommand extends Command
{
    public function __construct(
        #[Target(Actor::class)]
        public string $actorId,
        public int $requestNumber,
        public CreatePublicationVersionData $data,
        public PublicationMode $mode = PublicationMode::ByHand,
    ) {}
}
