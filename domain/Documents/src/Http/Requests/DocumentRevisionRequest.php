<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Requests;

use App\Http\Requests\RecordRequest;
use Domain\Documents\Models\Document;
use Domain\Documents\Models\DocumentRevision;
use Override;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * A document and one of its revisions, both named by the address.
 */
final class DocumentRevisionRequest extends RecordRequest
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
     * The revision of the document the address names by its number; not found when the document has none of it.
     */
    public function revision(): DocumentRevision
    {
        $number = (int) $this->route('revision');
        $document = $this->record();
        $revision = $document->firstNumberedRevision($number);

        return $revision->getOrThrow(new NotFoundHttpException());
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
