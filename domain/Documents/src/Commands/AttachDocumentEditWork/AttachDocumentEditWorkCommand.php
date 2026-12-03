<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\AttachDocumentEditWork;

use App\Actors\ActorReference;
use App\Bus\Command;

/**
 * Puts an agent's newly opened draft on its running stacks; only the open runs it.
 *
 * @extends Command<null>
 */
final readonly class AttachDocumentEditWorkCommand extends Command
{
    public function __construct(
        public string $draftId,
        public int $number,
        public int $version,
        public ActorReference $author,
    ) {}
}
