<?php

declare(strict_types=1);

namespace Domain\Documents\Support\Document;

use Domain\Documents\Support\PublicationSearchAccess;

/**
 * Who may search documents: an agent whose grant holds documents_read for at least one, limited to those, and every
 * signed-in user of the environment; a hit opens through documents_read, an excerpt hit at its line.
 *
 * @deprecated
 */
final readonly class DocumentSearchAccess extends PublicationSearchAccess
{
    protected function readName(): string
    {
        return 'documents_read';
    }

    protected function idArgument(): string
    {
        return 'doc_id';
    }
}
