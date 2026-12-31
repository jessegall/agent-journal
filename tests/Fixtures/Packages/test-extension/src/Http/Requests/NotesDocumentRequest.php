<?php

declare(strict_types=1);

namespace Domain\TestExtension\Http\Requests;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Documents\Contracts\DocumentContract;
use Domain\Documents\Contracts\DocumentsApi;
use Domain\Documents\DocumentFilters;
use Domain\Documents\DocumentsDomain;
use Illuminate\Container\Attributes\Scoped;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The request for the page that reads one document beside the list.
 */
#[Scoped]
#[RequiresOptionalDomain(DocumentsDomain::class)]
final class NotesDocumentRequest extends NotesDocumentsRequest
{
    /**
     * The document the address names, with its text; not found when the viewer may not read it.
     */
    public function document(): DocumentContract
    {
        return once($this->findDocument(...));
    }

    /**
     * The document as the door of the documents gives it now.
     */
    private function findDocument(): DocumentContract
    {
        $documents = $this->container->make(DocumentsApi::class);
        $filters = DocumentFilters::all()->only((string) $this->route('document'))->withText();

        return $documents->findFirst($filters)->getOrThrow(new NotFoundHttpException());
    }
}
