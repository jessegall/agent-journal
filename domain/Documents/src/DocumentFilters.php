<?php

declare(strict_types=1);

namespace Domain\Documents;

use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\ResourceFilters;
use Domain\Documents\Enums\DocumentType;
use Domain\Documents\Models\Document;
use Override;

/**
 * Which documents to read.
 *
 * @extends ResourceFilters<Document>
 */
final readonly class DocumentFilters extends ResourceFilters
{
    /**
     * The newest number first.
     */
    #[Override]
    protected function inDefaultOrder(): static
    {
        return $this->inOrder(static fn (ModelQuery $query): ModelQuery => $query->newestNumberFirst());
    }

    /**
     * Leaves the reports that agents handed in out.
     */
    public function withoutReports(): self
    {
        return $this->where(static fn (ModelQuery $query): ModelQuery => $query->forType(DocumentType::Document));
    }

    /**
     * Gives each document with its text.
     */
    public function withText(): self
    {
        return $this->loading(static fn (ModelQuery $query): ModelQuery => $query->withReadText());
    }
}
