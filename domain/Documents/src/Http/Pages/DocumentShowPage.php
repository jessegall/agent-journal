<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Pages;

use Domain\Documents\Http\Layouts\DocumentsPageLayout;
use Illuminate\Http\Request;

/**
 * One document beside the list. Opening it changes nothing.
 */
final class DocumentShowPage extends DocumentsPageLayout
{
    protected function selectedKey(Request $request): string|null
    {
        return $this->documentId($request);
    }

    protected function props(Request $request): array
    {
        $document = $this->documents->findOrFail($this->documentId($request));

        return ['target' => $document->asResource()];
    }

    /**
     * The id of the document in the address.
     */
    private function documentId(Request $request): string
    {
        return (string) $request->route('document');
    }
}
