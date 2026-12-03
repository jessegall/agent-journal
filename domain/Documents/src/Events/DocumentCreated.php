<?php

declare(strict_types=1);

namespace Domain\Documents\Events;

use App\Actors\ActorReference;
use App\Bus\Results\DefersUntilCommit;
use App\Http\Navigation\Contracts\ClientUpdate;

/**
 * A document was published with its first revision. It carries ids and the number, never the text.
 */
final readonly class DocumentCreated implements ClientUpdate, DocumentEvent
{
    use DefersUntilCommit;

    public function __construct(
        public string $documentId,
        public int $number,
        public ActorReference $actor,
    ) {}
}
