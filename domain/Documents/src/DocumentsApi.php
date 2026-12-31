<?php

declare(strict_types=1);

namespace Domain\Documents;

use App\Engine\Domains\Concerns\AccessesResources;
use App\Engine\Domains\ModelQuery;
use Domain\Documents\Models\Document;
use Domain\Documents\Resources\DocumentResource;
use Illuminate\Container\Attributes\Scoped;

/**
 * What other domains find of the documents.
 */
#[Scoped]
final readonly class DocumentsApi implements Contracts\DocumentsApi
{
    /**
     * @use AccessesResources<Document, DocumentResource, DocumentFilters>
     */
    use AccessesResources;

    /**
     * The documents the actor who looks may read, without their text.
     *
     * @return ModelQuery<Document>
     */
    private function records(): ModelQuery
    {
        return Document::reachableQuery()->forOtherDomains();
    }

    /**
     * {@inheritDoc}
     */
    private function unfiltered(): DocumentFilters
    {
        return DocumentFilters::all();
    }
}
