<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Requests;

use App\Http\Requests\RecordRequest;
use Domain\Documents\Models\Document;
use Override;

/**
 * The request of a page about one document.
 */
final class DocumentRequest extends RecordRequest
{
    /**
     * The document the address names; not found when it does not exist.
     */
    #[Override]
    public function record(): Document
    {
        return Document::query()->findOrFail($this->recordId());
    }

    /**
     * The route value that holds the document's id.
     */
    #[Override]
    protected function routeParameter(): string
    {
        return 'document';
    }
}
