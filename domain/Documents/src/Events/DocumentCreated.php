<?php

declare(strict_types=1);

namespace Domain\Documents\Events;

use App\Actors\ActorReference;
use App\Http\Contracts\ListSubjectFact;
use App\Http\Navigation\Contracts\ClientUpdate;
use Domain\Documents\Concerns\ChangesDocumentList;

/**
 * A document was published with its first revision. It carries ids and the number, never the text.
 *
 * @deprecated
 */
final readonly class DocumentCreated implements ClientUpdate, DocumentEvent, ListSubjectFact
{
    use ChangesDocumentList;

    public function __construct(
        public string $documentId,
        public int $number,
        public ActorReference $actor,
    ) {}
}
