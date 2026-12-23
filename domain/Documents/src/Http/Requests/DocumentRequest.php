<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Requests;

use App\Http\Requests\WrittenTextRequest;
use Domain\Documents\Models\Document;
use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * The request of a page about one document.
 */
#[Scoped]
class DocumentRequest extends WrittenTextRequest
{
    /**
     * The document the address names; not found when it does not exist.
     */
    #[Override]
    public function record(): Document
    {
        return once(fn (): Document => Document::reachableQuery()->findOrFail($this->recordId()));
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
