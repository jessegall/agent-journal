<?php

declare(strict_types=1);

namespace Domain\Documents\Support;

use Domain\Documents\Contracts\Drafts\DraftSource as DraftSourceContract;
use Domain\Documents\Data\DraftState;
use Domain\Documents\Data\DraftView;
use Domain\Documents\Enums\EditingStatus;
use Domain\Documents\Exceptions\DraftMissing;
use Domain\Documents\Http\Resolvers\PublishedDocumentResolver;
use Domain\Documents\Models\Document;
use Domain\Documents\Models\DocumentDraft;
use Illuminate\Container\Attributes\Scoped;

/**
 * @deprecated
 */
#[Scoped]
final readonly class DraftSource implements DraftSourceContract
{
    public function __construct(

        private RequestEditor $editors,

    ) {}

    public function current(int $documentNumber): DraftView
    {
        $document = $this->publishedWithDraft($documentNumber);

        $draft = $document->draft ?? throw DraftMissing::forDocument($documentNumber);

        if (! $draft->isEditingIn($this->editors->editor(), $this->editors->profileSessionId())) {
            throw DraftMissing::forDocument($documentNumber);
        }

        return $draft->view($document);
    }

    public function stateOf(int $documentNumber): DraftState
    {
        $document = $this->publishedWithDraft($documentNumber);

        $draft = $document->draft;

        if ($draft === null) {
            return DraftState::from(['status' => EditingStatus::Free]);
        }

        if (! $draft->isEditingIn($this->editors->editor(), $this->editors->profileSessionId())) {
            return $this->heldState($draft, $document);
        }

        return DraftState::from(['status' => EditingStatus::HeldByViewer, 'draft' => $draft->view($document)]);
    }

    /**
     * The state of a draft someone else holds: who holds it and the draft itself.
     */
    private function heldState(DocumentDraft $draft, Document $document): DraftState
    {
        return DraftState::from([
            'status' => EditingStatus::Held,
            'holder' => $draft->holder_label,
            'held' => $draft->view($document),
        ]);
    }

    /**
     * The published document of the number, with its draft loaded.
     *
     * @throws DraftMissing when no published document has the number
     */
    private function publishedWithDraft(int $documentNumber): Document
    {
        $missing = DraftMissing::forDocument($documentNumber);
        $published = PublishedDocumentResolver::withNumber($documentNumber)->resolve();

        return $published->getOrThrow($missing);
    }
}
