<?php

declare(strict_types=1);

namespace EngineTests\Fixtures;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;

/**
 * Puts a book on a box.
 */
final readonly class ShelveBookCommand extends Command
{
    public function __construct(
        #[Target(Box::class)]
        public string $boxId,
        public string $title,
    ) {}
}
