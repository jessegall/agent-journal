<?php

declare(strict_types=1);

namespace Domain\Documents\Events;

use App\Bus\Results\DefersUntilCommit;

/**
 * A new document took its first revision.
 */
final readonly class DocumentFirstRevisionSet implements DocumentEvent
{
    use DefersUntilCommit;

    public function __construct(public string $documentId, public string $revisionId) {}
}
